(function() {
  'use strict';

  // ==================== STATE MANAGEMENT ====================
  let vaultData = [];         // In-memory decrypted records
  let vaultKey = null;         // Derived CryptoKey for vault
  let isUnlocked = false;      // Unlock state
  let activeTab = 'history';   // 'history' or 'favorites'
  let searchQuery = '';        // Active search filter
  let autoSaveEnabled = false; // Auto-save records toggle

  // Active inputs
  let currentOtpInterval = null;
  let activeOtpSecret = '';    // Active secret for main generator
  let activeOtpIssuer = '';
  let activeOtpLabel = '';

  let expandedRecordId = null; // ID of record showing inline OTP

  // Constants
  const STORAGE_VAULT_KEY = '_2fa_secure_vault';
  const STORAGE_AUTOSAVE_KEY = '_2fa_autosave_setting';

  // ==================== DOM ELEMENTS ====================
  const dom = {
    storageBadge: document.getElementById('storage-status-badge'),
    badgeText: document.getElementById('badge-text'),
    lockBtn: document.getElementById('lock-btn'),
    setupMasterBtn: document.getElementById('setup-master-btn'),
    themeToggleBtn: document.getElementById('theme-toggle-btn'),
    
    secretInput: document.getElementById('secret-input'),
    algoSelect: document.getElementById('algo-select'),
    clearInputBtn: document.getElementById('clear-input-btn'),
    autoSaveToggle: document.getElementById('auto-save-toggle'),
    generateBtn: document.getElementById('generate-btn'),
    
    otpOutputCard: document.getElementById('otp-output-card'),
    otpIssuer: document.getElementById('otp-issuer'),
    otpLabel: document.getElementById('otp-label'),
    otpCode: document.getElementById('otp-code'),
    copyOtpBtn: document.getElementById('copy-otp-btn'),
    timerProgress: document.getElementById('timer-progress'),
    timerText: document.getElementById('timer-text'),
    
    tabHistory: document.getElementById('tab-history'),
    tabFavorites: document.getElementById('tab-favorites'),
    exportBtn: document.getElementById('export-btn'),
    importBtn: document.getElementById('import-btn'),
    recordSearch: document.getElementById('record-search'),
    recordsContainer: document.getElementById('records-list-container'),
    
    modalBackdrop: document.getElementById('modal-backdrop'),
    setupModal: document.getElementById('setup-master-modal'),
    setupPasswordInput: document.getElementById('setup-password-input'),
    setupPasswordConfirm: document.getElementById('setup-password-confirm'),
    strengthBar: document.getElementById('strength-bar'),
    strengthText: document.getElementById('strength-text'),
    confirmSetupBtn: document.getElementById('confirm-setup-btn'),
    
    unlockModal: document.getElementById('unlock-modal'),
    unlockPasswordInput: document.getElementById('unlock-password-input'),
    unlockErrorMsg: document.getElementById('unlock-error-msg'),
    confirmUnlockBtn: document.getElementById('confirm-unlock-btn'),
    
    exportModal: document.getElementById('export-modal'),
    exportPasswordInput: document.getElementById('export-password-input'),
    exportPasswordConfirm: document.getElementById('export-password-confirm'),
    exportErrorMsg: document.getElementById('export-error-msg'),
    confirmExportBtn: document.getElementById('confirm-export-btn'),
    
    importModal: document.getElementById('import-modal'),
    importFileInput: document.getElementById('import-file-input'),
    importPasswordInput: document.getElementById('import-password-input'),
    importErrorMsg: document.getElementById('import-error-msg'),
    confirmImportBtn: document.getElementById('confirm-import-btn'),
    
    remarkModal: document.getElementById('remark-modal'),
    remarkInput: document.getElementById('remark-input'),
    confirmRemarkBtn: document.getElementById('confirm-remark-btn'),
    
    messageModal: document.getElementById('message-modal'),
    msgTitle: document.getElementById('msg-title'),
    msgContent: document.getElementById('msg-content'),
    msgBtnCancel: document.getElementById('msg-btn-cancel'),
    msgBtnOk: document.getElementById('msg-btn-ok'),
    
    clearVaultBtn: document.getElementById('clear-vault-btn'),
    clearVaultModal: document.getElementById('clear-vault-modal'),
    clearConfirmInput: document.getElementById('clear-confirm-input'),
    clearErrorMsg: document.getElementById('clear-error-msg'),
    confirmClearBtn: document.getElementById('confirm-clear-btn')
  };

  // ==================== BASE32 DECODER ====================
  function base32ToBytes(base32) {
    base32 = base32.replace(/\s+/g, '').toUpperCase();
    base32 = base32.replace(/=+$/, '');
    
    if (!base32) {
      throw new Error('密钥不能为空');
    }
    
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const length = base32.length;
    const bytes = [];
    let bits = 0;
    let value = 0;
    
    for (let i = 0; i < length; i++) {
      const idx = alphabet.indexOf(base32[i]);
      if (idx === -1) {
        throw new Error('密钥中包含无效的 Base32 字符: ' + base32[i]);
      }
      value = (value << 5) | idx;
      bits += 5;
      
      if (bits >= 8) {
        bytes.push((value >>> (bits - 8)) & 255);
        bits -= 8;
      }
    }
    
    return new Uint8Array(bytes);
  }

  // ==================== CRYPTOGRAPHIC ENVELOPE ====================
  // Helper to convert byte array to Hex string
  function bytesToHex(bytes) {
    return Array.from(bytes).map(b => b.toString(16).padStart(2, '0')).join('');
  }

  // Helper to convert Hex string to byte array
  function hexToBytes(hex) {
    if (hex.length % 2 !== 0) throw new Error('Hex length must be even');
    const bytes = new Uint8Array(hex.length / 2);
    for (let i = 0; i < bytes.length; i++) {
      bytes[i] = parseInt(hex.substr(i * 2, 2), 16);
    }
    return bytes;
  }

  // PBKDF2 Key Derivation
  async function deriveKeyFromPassword(password, saltBytes) {
    const enc = new TextEncoder();
    const baseKey = await window.crypto.subtle.importKey(
      'raw',
      enc.encode(password),
      'PBKDF2',
      false,
      ['deriveKey']
    );
    return await window.crypto.subtle.deriveKey(
      {
        name: 'PBKDF2',
        salt: saltBytes,
        iterations: 100000,
        hash: 'SHA-256'
      },
      baseKey,
      { name: 'AES-GCM', length: 256 },
      false,
      ['encrypt', 'decrypt']
    );
  }

  // Encrypt payload
  async function encryptVault(plaintext, password) {
    const saltBytes = window.crypto.getRandomValues(new Uint8Array(16));
    const ivBytes = window.crypto.getRandomValues(new Uint8Array(12));
    const aesKey = await deriveKeyFromPassword(password, saltBytes);
    
    const enc = new TextEncoder();
    const ciphertextBuffer = await window.crypto.subtle.encrypt(
      { name: 'AES-GCM', iv: ivBytes },
      aesKey,
      enc.encode(plaintext)
    );
    
    return {
      salt: bytesToHex(saltBytes),
      iv: bytesToHex(ivBytes),
      ciphertext: bytesToHex(new Uint8Array(ciphertextBuffer))
    };
  }

  // Decrypt payload
  async function decryptVault(envelope, password) {
    const saltBytes = hexToBytes(envelope.salt);
    const ivBytes = hexToBytes(envelope.iv);
    const ciphertextBytes = hexToBytes(envelope.ciphertext);
    const aesKey = await deriveKeyFromPassword(password, saltBytes);
    
    const decryptedBuffer = await window.crypto.subtle.decrypt(
      { name: 'AES-GCM', iv: ivBytes },
      aesKey,
      ciphertextBytes
    );
    
    const dec = new TextDecoder();
    return dec.decode(decryptedBuffer);
  }

  // ==================== TOTP ENGINE ====================
  async function calculateTOTP(secretBase32, period = 30, digits = 6, algo = 'SHA-1') {
    try {
      const secretBytes = base32ToBytes(secretBase32);
      const epoch = Math.floor(Date.now() / 1000);
      const counter = Math.floor(epoch / period);
      
      // Convert counter to 8-byte big-endian buffer
      const buffer = new ArrayBuffer(8);
      const view = new DataView(buffer);
      view.setUint32(0, 0); // High 32 bits
      view.setUint32(4, counter); // Low 32 bits
      
      const cryptoKey = await window.crypto.subtle.importKey(
        'raw',
        secretBytes,
        { name: 'HMAC', hash: { name: algo } },
        false,
        ['sign']
      );
      
      const signatureBuffer = await window.crypto.subtle.sign(
        'HMAC',
        cryptoKey,
        buffer
      );
      const signature = new Uint8Array(signatureBuffer);
      
      const offset = signature[signature.length - 1] & 0xf;
      const binary = 
        ((signature[offset] & 0x7f) << 24) |
        (signature[offset + 1] << 16) |
        (signature[offset + 2] << 8) |
        signature[offset + 3];
        
      const otp = binary % Math.pow(10, digits);
      let otpStr = otp.toString().padStart(digits, '0');
      
      if (digits === 6) {
        otpStr = otpStr.slice(0, 3) + ' ' + otpStr.slice(3);
      } else if (digits === 8) {
        otpStr = otpStr.slice(0, 4) + ' ' + otpStr.slice(4);
      }
      
      const timeLeft = period - (epoch % period);
      return { code: otpStr, timeLeft };
    } catch (e) {
      return { code: 'Error', timeLeft: 0, error: e.message };
    }
  }

  // Helper to parse dropdown value to parameters
  function parseTypeParams(value) {
    // Value format: totp-{algo}-{digits}d-{period}s
    const parts = value.split('-');
    let algo = 'SHA-1';
    if (parts[1] === 'sha256') algo = 'SHA-256';
    if (parts[1] === 'sha512') algo = 'SHA-512';
    
    const digits = parseInt(parts[2]) || 6;
    const period = parseInt(parts[3]) || 30;
    
    return { algo, digits, period };
  }

  // Helper to map parameters to dropdown value
  function getDropdownValueFromParams(algo, digits, period) {
    const a = algo.toLowerCase().replace('-', '');
    return `totp-${a}-${digits}d-${period}s`;
  }

  // ==================== OTP URI PARSER ====================
  function parseOtpAuthUri(uri) {
    try {
      if (!uri.startsWith('otpauth://')) return null;
      const url = new URL(uri);
      if (url.protocol !== 'otpauth:' || url.host !== 'totp') {
        throw new Error('只支持 TOTP 验证码');
      }
      
      let path = decodeURIComponent(url.pathname);
      if (path.startsWith('/')) {
        path = path.slice(1);
      }
      
      let issuer = url.searchParams.get('issuer') || '';
      let label = path;
      
      if (path.includes(':')) {
        const parts = path.split(':');
        const pathIssuer = parts[0].trim();
        const pathLabel = parts.slice(1).join(':').trim();
        if (!issuer) {
          issuer = pathIssuer;
        }
        label = pathLabel;
      }
      
      const secret = url.searchParams.get('secret');
      if (!secret) {
        throw new Error('URI 中缺失密钥 (secret) 参数');
      }
      
      // Parse optional parameters from standard otpauth
      const algorithm = (url.searchParams.get('algorithm') || 'SHA1').toUpperCase();
      let algo = 'SHA-1';
      if (algorithm === 'SHA256') algo = 'SHA-256';
      if (algorithm === 'SHA512') algo = 'SHA-512';
      
      const digits = parseInt(url.searchParams.get('digits')) || 6;
      const period = parseInt(url.searchParams.get('period')) || 30;
      
      return {
        secret: secret.trim(),
        issuer: issuer.trim() || '未识别',
        label: label.trim() || '无账号名',
        algo,
        digits,
        period
      };
    } catch (e) {
      console.warn('解析 otpauth URI 失败:', e.message);
      return null;
    }
  }

  // ==================== MODAL WINDOW SYSTEM ====================
  let activeModal = null;
  let activeModalCancels = [];

  function openModal(modalEl) {
    // Hide any currently active modal
    if (activeModal) {
      closeActiveModal();
    }
    
    dom.modalBackdrop.style.display = 'block';
    modalEl.style.display = 'flex';
    activeModal = modalEl;
    
    // Focus first input inside the modal
    const firstInput = modalEl.querySelector('input');
    if (firstInput) {
      setTimeout(() => firstInput.focus(), 100);
    }
  }

  function closeActiveModal(isConfirm = false) {
    if (activeModal) {
      // 关闭弹窗时清理密码输入框残留
      activeModal.querySelectorAll('input[type="password"]').forEach(inp => { inp.value = ''; });
      activeModal.style.display = 'none';
      activeModal = null;
    }
    dom.modalBackdrop.style.display = 'none';
    
    // Trigger any registered close/cancel hooks
    while (activeModalCancels.length > 0) {
      const cb = activeModalCancels.pop();
      if (cb) cb(isConfirm);
    }
  }

  // Safe Dialog Builders (Replacing alert/confirm/prompt)
  function triggerAlert(title, content, onOk) {
    dom.msgTitle.textContent = title;
    dom.msgContent.textContent = content;
    dom.msgBtnCancel.style.display = 'none';
    
    const clickHandler = () => {
      dom.msgBtnOk.removeEventListener('click', clickHandler);
      closeActiveModal(true);
      if (onOk) onOk();
    };
    
    dom.msgBtnOk.addEventListener('click', clickHandler);
    
    // Clean escape registration
    activeModalCancels.push(() => {
      dom.msgBtnOk.removeEventListener('click', clickHandler);
    });
    
    openModal(dom.messageModal);
  }

  function triggerConfirm(title, content, onConfirm, onCancel) {
    dom.msgTitle.textContent = title;
    dom.msgContent.textContent = content;
    dom.msgBtnCancel.style.display = 'inline-flex';
    
    const okHandler = () => {
      dom.msgBtnOk.removeEventListener('click', okHandler);
      dom.msgBtnCancel.removeEventListener('click', cancelHandler);
      closeActiveModal(true);
      if (onConfirm) onConfirm();
    };
    
    const cancelHandler = () => {
      dom.msgBtnOk.removeEventListener('click', okHandler);
      dom.msgBtnCancel.removeEventListener('click', cancelHandler);
      closeActiveModal(false);
    };
    
    dom.msgBtnOk.addEventListener('click', okHandler);
    dom.msgBtnCancel.addEventListener('click', cancelHandler);
    
    activeModalCancels.push((isConfirm) => {
      dom.msgBtnOk.removeEventListener('click', okHandler);
      dom.msgBtnCancel.removeEventListener('click', cancelHandler);
      if (isConfirm !== true && onCancel) onCancel();
    });
    
    openModal(dom.messageModal);
  }

  // Helper to parse SVG strings into DOM elements with correct XML namespace
  function parseSvg(svgStr) {
    if (!svgStr.includes('xmlns=')) {
      svgStr = svgStr.replace('<svg', '<svg xmlns="http://www.w3.org/2000/svg"');
    }
    return new DOMParser().parseFromString(svgStr, 'image/svg+xml').documentElement;
  }

  // ==================== THEME CONTROLLER ====================
  const THEME_KEY = '_2fa_theme';
  let currentTheme = 'light';

  function detectSiteTheme() {
    try {
      const m1 = localStorage.getItem('baisulight_mode');
      if (m1 === 'dark' || m1 === 'light') return m1;
      const m2 = localStorage.getItem('onenav_theme_mode');
      if (m2 === 'dark' || m2 === 'light') return m2;
    } catch (e) {}
    const ck = document.cookie.match(/(?:^|;\s*)theme=([^;]*)/);
    if (ck && decodeURIComponent(ck[1]) === 'dark') return 'dark';
    try {
      const m3 = localStorage.getItem(THEME_KEY);
      if (m3 === 'dark' || m3 === 'light') return m3;
    } catch (e) {}
    return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
  }

  function initTheme() {
    setTheme(detectSiteTheme(), false);
    window.addEventListener('storage', (e) => {
      if ((e.key === 'baisulight_mode' || e.key === 'onenav_theme_mode') && (e.newValue === 'dark' || e.newValue === 'light')) {
        setTheme(e.newValue, false);
      }
    });
  }

  function setTheme(theme, syncSite = true) {
    currentTheme = theme;
    if (theme === 'light') {
      document.documentElement.setAttribute('data-theme', 'light');
      dom.themeToggleBtn.replaceChildren();
      const moonSvg = parseSvg('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>');
      dom.themeToggleBtn.appendChild(moonSvg);
      dom.themeToggleBtn.title = '切换至夜间模式';
    } else {
      document.documentElement.removeAttribute('data-theme');
      dom.themeToggleBtn.replaceChildren();
      const sunSvg = parseSvg('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>');
      dom.themeToggleBtn.appendChild(sunSvg);
      dom.themeToggleBtn.title = '切换至日间模式';
    }
    try {
      localStorage.setItem(THEME_KEY, theme);
      if (syncSite) {
        localStorage.setItem('baisulight_mode', theme);
        localStorage.setItem('onenav_theme_mode', theme);
      }
    } catch (e) {}
  }

  function toggleTheme() {
    if (currentTheme === 'light') {
      setTheme('dark', true);
    } else {
      setTheme('light', true);
    }
  }

  // ==================== VAULT CONTROLLER ====================
  // Check storage status
  function updateStorageStatusUI() {
    const rawVault = localStorage.getItem(STORAGE_VAULT_KEY);
    
    // Remove all old classes
    dom.storageBadge.className = 'status-badge';
    
    if (!rawVault) {
      // Not setup
      dom.storageBadge.classList.add('state-not-set');
      dom.badgeText.textContent = '安全存储未启用';
      dom.lockBtn.style.display = 'none';
      dom.setupMasterBtn.style.display = 'inline-flex';
      dom.setupMasterBtn.textContent = '启用安全存储';
    } else if (!isUnlocked) {
      // Locked
      dom.storageBadge.classList.add('state-locked');
      dom.badgeText.textContent = '记录已加密锁定';
      dom.lockBtn.style.display = 'inline-flex';
      // Set to locked SVG
      dom.lockBtn.replaceChildren();
      const lockSvg = parseSvg(
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>'
      );
      dom.lockBtn.appendChild(lockSvg);
      
      dom.setupMasterBtn.style.display = 'none';
    } else {
      // Unlocked
      dom.storageBadge.classList.add('state-unlocked');
      dom.badgeText.textContent = '本地安全已解锁';
      dom.lockBtn.style.display = 'inline-flex';
      // Set to unlocked SVG
      dom.lockBtn.replaceChildren();
      const unlockSvg = parseSvg(
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 9.9-1"></path></svg>'
      );
      dom.lockBtn.appendChild(unlockSvg);
      
      dom.setupMasterBtn.style.display = 'inline-flex';
      dom.setupMasterBtn.textContent = '更换主密码';
    }
    
    renderRecords();
  }

  // Lock the Vault
  function lockVault() {
    vaultData = [];
    vaultKey = null;
    isUnlocked = false;
    expandedRecordId = null;
    activeOtpSecret = '';
    activeOtpIssuer = '';
    activeOtpLabel = '';
    if (currentOtpInterval) {
      clearInterval(currentOtpInterval);
      currentOtpInterval = null;
    }
    if (inactivityTimer) {
      clearTimeout(inactivityTimer);
      inactivityTimer = null;
    }
    dom.secretInput.value = '';
    dom.otpOutputCard.style.display = 'none';
    sessionStorage.removeItem('_2fa_session_password');
    updateStorageStatusUI();
  }

  // Save memory changes to LocalStorage (Encrypted)
  async function saveVaultToDisk() {
    if (!isUnlocked || !vaultKey) {
      console.warn('Cannot write vault: Locked or no key available.');
      return;
    }
    
    try {
      const plaintext = JSON.stringify(vaultData);
      
      // We reuse the cached vaultKey or build an envelope using the original master password
      // Since deriving is fast, but we don't want to cache plaintext password,
      // we can encrypt with the derived AES key directly! Wait, AES-GCM encryption requires the CryptoKey.
      // So we can use vaultKey directly!
      const saltBytes = window.crypto.getRandomValues(new Uint8Array(16));
      const ivBytes = window.crypto.getRandomValues(new Uint8Array(12));
      
      const enc = new TextEncoder();
      const ciphertextBuffer = await window.crypto.subtle.encrypt(
        { name: 'AES-GCM', iv: ivBytes },
        vaultKey,
        enc.encode(plaintext)
      );
      
      // To recover the vault next time, we need the salt and IV.
      // Wait, if we encrypt with vaultKey directly, vaultKey was derived from the salt stored in the envelope!
      // Ah! If we change the salt, we would need to derive a new key.
      // So we must KEEP the original salt. We should only generate a new IV.
      // Let's store the envelope info in localStorage.
      const originalEnvelope = JSON.parse(localStorage.getItem(STORAGE_VAULT_KEY));
      const newEnvelope = {
        salt: originalEnvelope.salt,
        iv: bytesToHex(ivBytes),
        ciphertext: bytesToHex(new Uint8Array(ciphertextBuffer))
      };
      
      localStorage.setItem(STORAGE_VAULT_KEY, JSON.stringify(newEnvelope));
    } catch (e) {
      console.error('保存记录加密失败:', e);
      triggerAlert('保存错误', '无法加密保存您的历史数据，请检查环境！');
    }
  }

  // Create or set a new master password
  async function setupMasterPassword(password) {
    try {
      // 1. If we have data, we keep it. If not, start empty.
      const rawVault = localStorage.getItem(STORAGE_VAULT_KEY);
      let existingRecords = [];
      
      if (rawVault && isUnlocked) {
        existingRecords = [...vaultData];
      }
      
      // 2. Encrypt empty array or existing records with new password
      const payloadString = JSON.stringify(existingRecords);
      const envelope = await encryptVault(payloadString, password);
      
      // 3. Save to localStorage
      localStorage.setItem(STORAGE_VAULT_KEY, JSON.stringify(envelope));
      
      // 4. Derive and cache key in memory
      const saltBytes = hexToBytes(envelope.salt);
      vaultKey = await deriveKeyFromPassword(password, saltBytes);
      vaultData = existingRecords;
      isUnlocked = true;
      resetInactivityTimer();
      
      updateStorageStatusUI();
      triggerAlert('设置成功', '安全加密存储已配置，历史记录现已受主密码保护！');
    } catch (e) {
      console.error('设置主密码失败:', e);
      triggerAlert('操作失败', '设置加密环境时出错，请重试！');
    }
  }

  // Attempt Unlock
  async function unlockVault(password) {
    try {
      const rawVault = localStorage.getItem(STORAGE_VAULT_KEY);
      if (!rawVault) return false;
      
      const envelope = JSON.parse(rawVault);
      const decrypted = await decryptVault(envelope, password);
      
      // Decrypt success! Parse data
      vaultData = JSON.parse(decrypted);
      
      // Derive and cache the key for this session
      const saltBytes = hexToBytes(envelope.salt);
      vaultKey = await deriveKeyFromPassword(password, saltBytes);
      isUnlocked = true;
      resetInactivityTimer();
      
      updateStorageStatusUI();
      return true;
    } catch (e) {
      console.warn('Unlock failed: Invalid password or corruption', e);
      return false;
    }
  }

  // Auto-lock on inactivity (15 mins) or visibility change
  let inactivityTimer = null;
  function resetInactivityTimer() {
    if (inactivityTimer) clearTimeout(inactivityTimer);
    if (isUnlocked) {
      inactivityTimer = setTimeout(() => {
        lockVault();
        triggerAlert('已自动加锁', '检测到长时间未操作，已自动将历史记录加锁保护。');
      }, 15 * 60 * 1000); // 15 minutes
    }
  }

  ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(evt => {
    window.addEventListener(evt, resetInactivityTimer, { passive: true });
  });

  // Optional visibilitychange listener removed to allow tab switching without auto-locking.

  // ==================== RENDERING UTILITIES (XSS SECURE) ====================
  function renderRecords() {
    dom.recordsContainer.replaceChildren();
    
    const rawVault = localStorage.getItem(STORAGE_VAULT_KEY);
    
    // If not setup
    if (!rawVault) {
      const ph = createPlaceholder(
        'security',
        '安全存储未启用',
        '启用安全存储后，可将验证码保存到本地，并使用主密码保护，防范其他恶意扩展读取。',
        () => { openModal(dom.setupModal); }
      );
      dom.recordsContainer.appendChild(ph);
      return;
    }
    
    // If locked
    if (!isUnlocked) {
      const ph = createPlaceholder(
        'lock',
        '记录已加密锁定',
        '请输入主密码以解锁并管理您的历史验证码。',
        () => {
          dom.unlockPasswordInput.value = '';
          dom.unlockErrorMsg.style.display = 'none';
          openModal(dom.unlockModal);
        },
        '解锁历史'
      );
      dom.recordsContainer.appendChild(ph);
      return;
    }
    
    // If unlocked but empty
    const filtered = vaultData.filter(item => {
      // Tab filter
      if (activeTab === 'favorites' && !item.starred) return false;
      
      // Search query filter
      if (searchQuery) {
        const q = searchQuery.toLowerCase();
        const issuerMatch = (item.issuer || '').toLowerCase().includes(q);
        const labelMatch = (item.label || '').toLowerCase().includes(q);
        const remarkMatch = (item.remark || '').toLowerCase().includes(q);
        return issuerMatch || labelMatch || remarkMatch;
      }
      
      return true;
    });
    
    if (filtered.length === 0) {
      const text = searchQuery ? '未找到符合搜索条件的记录' : (activeTab === 'favorites' ? '您的收藏夹是空的' : '暂无记录');
      const desc = searchQuery ? '尝试更改您的关键词再试一次。' : '生成的验证码在此展示。点击“自动保存”或生成后保存到历史。';
      const ph = createPlaceholder('empty', text, desc);
      dom.recordsContainer.appendChild(ph);
      return;
    }
    
    // Sort records: favorites first, then newest first
    filtered.sort((a, b) => {
      if (a.starred && !b.starred) return -1;
      if (!a.starred && b.starred) return 1;
      return b.createdTime - a.createdTime;
    });
    
    // Create elements
    filtered.forEach(item => {
      const card = document.createElement('div');
      card.className = 'record-item';
      if (expandedRecordId === item.id) {
        card.classList.add('expanded');
      }
      
      const topRow = document.createElement('div');
      topRow.className = 'record-item-top';
      
      // Identity info
      const iden = document.createElement('div');
      iden.className = 'record-item-identity';
      
      const issuerRow = document.createElement('div');
      issuerRow.style.display = 'flex';
      issuerRow.style.alignItems = 'center';
      issuerRow.style.gap = '8px';
      
      const issuer = document.createElement('span');
      issuer.className = 'record-issuer';
      issuer.textContent = item.issuer || 'Local';
      
      const typeBadge = document.createElement('span');
      typeBadge.className = 'type-badge';
      const cleanAlgo = (item.algo || 'SHA-1').replace('SHA-', '');
      typeBadge.textContent = `${cleanAlgo} / ${item.digits || 6}位 / ${item.period || 30}秒`;
      
      issuerRow.appendChild(issuer);
      issuerRow.appendChild(typeBadge);
      iden.appendChild(issuerRow);
      
      const label = document.createElement('span');
      label.className = 'record-label';
      label.textContent = item.label || 'Generated Code';
      iden.appendChild(label);
      
      if (item.remark) {
        const rem = document.createElement('span');
        rem.className = 'record-remark';
        rem.textContent = item.remark;
        iden.appendChild(rem);
      }
      
      // Actions
      const acts = document.createElement('div');
      acts.className = 'record-item-actions';
      
      // Star/Favorite button
      const starBtn = document.createElement('button');
      starBtn.className = 'record-action-btn btn-star';
      if (item.starred) starBtn.classList.add('starred');
      starBtn.title = item.starred ? '取消收藏' : '加入收藏';
      
      const starSvgStr = item.starred 
        ? '<svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>'
        : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>';
      const starSvg = parseSvg(starSvgStr);
      starBtn.appendChild(starSvg);
      
      starBtn.addEventListener('click', async (e) => {
        e.stopPropagation();
        item.starred = !item.starred;
        await saveVaultToDisk();
        renderRecords();
      });
      
      // Edit Remark button
      const editBtn = document.createElement('button');
      editBtn.className = 'record-action-btn';
      editBtn.title = '修改备注';
      const editSvg = parseSvg(
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>'
      );
      editBtn.appendChild(editSvg);
      
      editBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        dom.remarkInput.value = item.remark || '';
        openModal(dom.remarkModal);
        
        const saveHandler = async () => {
          item.remark = dom.remarkInput.value.trim();
          await saveVaultToDisk();
          closeActiveModal();
          renderRecords();
          dom.confirmRemarkBtn.removeEventListener('click', saveHandler);
        };
        
        dom.confirmRemarkBtn.addEventListener('click', saveHandler);
        
        activeModalCancels.push(() => {
          dom.confirmRemarkBtn.removeEventListener('click', saveHandler);
        });
      });
      
      // Delete button
      const delBtn = document.createElement('button');
      delBtn.className = 'record-action-btn btn-delete';
      delBtn.title = '删除记录';
      const delSvg = parseSvg(
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>'
      );
      delBtn.appendChild(delSvg);
      
      delBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        triggerConfirm('确认删除', `确定要删除此条记录吗？ (${item.issuer}:${item.label})`, async () => {
          vaultData = vaultData.filter(d => d.id !== item.id);
          if (expandedRecordId === item.id) {
            expandedRecordId = null;
          }
          await saveVaultToDisk();
          renderRecords();
        });
      });
      
      acts.appendChild(starBtn);
      acts.appendChild(editBtn);
      acts.appendChild(delBtn);
      
      topRow.appendChild(iden);
      topRow.appendChild(acts);
      card.appendChild(topRow);
      
      // If expanded, show the active live code and its countdown timer
      if (expandedRecordId === item.id) {
        const otpBox = document.createElement('div');
        otpBox.className = 'record-otp-box';
        
        const codeSpan = document.createElement('span');
        codeSpan.className = 'record-otp-code';
        codeSpan.textContent = '加载中...';
        
        const timerSpan = document.createElement('span');
        timerSpan.className = 'record-otp-timer';
        
        const secText = document.createElement('span');
        secText.className = 'record-timer-sec';
        secText.textContent = '30';
        
        timerSpan.appendChild(secText);
        timerSpan.appendChild(document.createTextNode(' 秒后过期'));
        
        otpBox.appendChild(codeSpan);
        otpBox.appendChild(timerSpan);
        card.appendChild(otpBox);
        
        // Immediate tick to render
        calculateTOTP(item.secret, item.period || 30, item.digits || 6, item.algo || 'SHA-1').then(res => {
          if (expandedRecordId === item.id) {
            codeSpan.textContent = res.code;
            secText.textContent = res.timeLeft;
          }
        });
      }
      
      card.addEventListener('click', () => {
        if (expandedRecordId === item.id) {
          expandedRecordId = null;
        } else {
          expandedRecordId = item.id;
        }
        renderRecords();
      });
      
      dom.recordsContainer.appendChild(card);
    });
  }

  // Placeholder factory
  function createPlaceholder(type, title, desc, actionCallback, actionText) {
    const root = document.createElement('div');
    root.className = 'placeholder-view';
    
    const iconDiv = document.createElement('div');
    iconDiv.className = 'placeholder-icon';
    
    let svgContent = '';
    if (type === 'lock') {
      svgContent = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';
    } else if (type === 'security') {
      svgContent = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>';
    } else {
      svgContent = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>';
    }
    
    const svgNode = parseSvg(svgContent);
    iconDiv.appendChild(svgNode);
    
    const titleDiv = document.createElement('div');
    titleDiv.className = 'placeholder-title';
    titleDiv.textContent = title;
    
    const descDiv = document.createElement('div');
    descDiv.className = 'placeholder-desc';
    descDiv.textContent = desc;
    
    root.appendChild(iconDiv);
    root.appendChild(titleDiv);
    root.appendChild(descDiv);
    
    if (actionCallback && actionText) {
      const btn = document.createElement('button');
      btn.className = 'btn btn-secondary';
      btn.style.marginTop = '12px';
      btn.textContent = actionText;
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        actionCallback();
      });
      root.appendChild(btn);
    }
    
    return root;
  }

  // ==================== MASTER PASSWORD STRENGTH ====================
  function estimatePasswordStrength(pass) {
    if (!pass) return 0;
    let score = 0;
    if (pass.length >= 6) score++;
    if (pass.length >= 10) score++;
    
    const hasLetters = /[a-zA-Z]/.test(pass);
    const hasNumbers = /[0-9]/.test(pass);
    const hasSpecial = /[^a-zA-Z0-9]/.test(pass);
    
    if (hasLetters && hasNumbers) score++;
    if (hasSpecial && pass.length >= 8) score++;
    
    // Cap at 3 levels
    if (score <= 1) return 1;
    if (score <= 3) return 2;
    return 3;
  }

  function updateStrengthUI(strength) {
    dom.strengthMeter = dom.setupModal.querySelector('.strength-meter');
    dom.strengthMeter.setAttribute('data-strength', strength);
    
    if (strength === 0) {
      dom.strengthText.textContent = '密码强度：无';
    } else if (strength === 1) {
      dom.strengthText.textContent = '密码强度：弱 (至少需要包含字母和数字)';
    } else if (strength === 2) {
      dom.strengthText.textContent = '密码强度：中 (建议设置更长的密码)';
    } else if (strength === 3) {
      dom.strengthText.textContent = '密码强度：强 (安全防护等级高)';
    }
  }

  // ==================== IMPORT / EXPORT ENVELOPE HANDLERS ====================
  async function performExport(password) {
    try {
      // 1. Gather all records (plain JSON format)
      const dataPayload = {
        version: '1.0.0',
        exportedTime: Date.now(),
        records: vaultData
      };
      
      const payloadString = JSON.stringify(dataPayload);
      
      // 2. Encrypt using PBKDF2/AES-GCM with custom password
      const envelope = await encryptVault(payloadString, password);
      
      // 3. Trigger JSON File download
      const envelopeString = JSON.stringify(envelope);
      const blob = new Blob([envelopeString], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      
      const a = document.createElement('a');
      a.href = url;
      a.download = `2fa_backup_${new Date().toISOString().slice(0,10)}.json`;
      document.body.appendChild(a);
      a.click();
      
      // Clean up link
      setTimeout(() => {
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
      }, 0);
      
      closeActiveModal();
      triggerAlert('导出成功', '您的历史数据已成功加密导出！请妥善保存您的加密密码，丢失密码将无法找回此备份。');
    } catch (e) {
      console.error('备份导出失败:', e);
      dom.exportErrorMsg.textContent = '加密导出过程中出错，请重试！';
      dom.exportErrorMsg.style.display = 'block';
    }
  }

  async function performImport(file, password) {
    try {
      const reader = new FileReader();
      
      const readPromise = new Promise((resolve, reject) => {
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(reader.error);
        reader.readAsText(file);
      });
      
      const fileContent = await readPromise;
      
      // Try to parse the envelope structure
      let envelope;
      try {
        envelope = JSON.parse(fileContent);
      } catch (e) {
        throw new Error('无效的备份文件：无法解析 JSON 格式。');
      }
      
      if (!envelope.salt || !envelope.iv || !envelope.ciphertext) {
        throw new Error('无效的备份格式：未检测到极盾 2FA 的加密密文信息。');
      }
      
      // Try decrypting with user password
      let decryptedText;
      try {
        decryptedText = await decryptVault(envelope, password);
      } catch (e) {
        throw new Error('解密失败：密码错误或备份文件已损坏。');
      }
      
      const parsedData = JSON.parse(decryptedText);
      
      if (!parsedData || !Array.isArray(parsedData.records)) {
        throw new Error('解密后的数据格式有误，无法读取记录。');
      }
      
      const importedRecords = parsedData.records;
      
      // Merge records (保留并校验 algo / digits / period)
      const VALID_ALGOS = ['SHA-1', 'SHA-256', 'SHA-512'];
      let addedCount = 0;
      importedRecords.forEach(imp => {
        if (!imp || typeof imp.secret !== 'string' || !imp.secret.trim()) return;
        const impAlgo = VALID_ALGOS.includes(imp.algo) ? imp.algo : 'SHA-1';
        const impDigits = (imp.digits === 8 || imp.digits === '8') ? 8 : 6;
        const impPeriod = (imp.period === 60 || imp.period === '60') ? 60 : 30;
        const normSecret = imp.secret.replace(/\s+/g, '');
        const exists = vaultData.some(item =>
          item.secret.replace(/\s+/g, '') === normSecret &&
          (item.algo || 'SHA-1') === impAlgo &&
          (item.digits || 6) === impDigits &&
          (item.period || 30) === impPeriod
        );
        if (!exists) {
          vaultData.push({
            id: imp.id || (Date.now() + '_' + Math.random().toString(36).substr(2, 9)),
            secret: imp.secret,
            issuer: imp.issuer || 'Imported',
            label: imp.label || 'Account',
            remark: imp.remark || '',
            starred: !!imp.starred,
            createdTime: imp.createdTime || Date.now(),
            algo: impAlgo,
            digits: impDigits,
            period: impPeriod
          });
          addedCount++;
        }
      });
      
      // Write merged records back to local storage
      await saveVaultToDisk();
      closeActiveModal();
      renderRecords();
      triggerAlert('导入成功', `成功导入并合并了 ${addedCount} 条新的 2FA 验证码记录！`);
    } catch (e) {
      console.warn('Import failed:', e);
      dom.importErrorMsg.textContent = e.message || '解密导入过程中发生未知错误。';
      dom.importErrorMsg.style.display = 'block';
    }
  }

  // ==================== UI STATE ACTIVE UPDATES ====================
  function copyTextToClipboard(text, successCallback) {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(successCallback);
    } else {
      // Fallback
      const textArea = document.createElement('textarea');
      textArea.value = text;
      textArea.style.position = 'fixed';
      textArea.style.left = '-999999px';
      document.body.appendChild(textArea);
      textArea.focus();
      textArea.select();
      try {
        document.execCommand('copy');
        successCallback();
      } catch (err) {
        console.error('Fallback copy failed', err);
      }
      document.body.removeChild(textArea);
    }
  }

  // Generate TOTP and start main display loop
  async function triggerMainGeneration() {
    const rawVal = dom.secretInput.value.trim();
    if (!rawVal) {
      triggerAlert('参数缺失', '请输入 2FA 密钥或 otpauth:// 链接');
      return;
    }
    
    // 1. Try parsing URI first
    let secret = rawVal;
    let issuer = 'Local';
    let label = 'Generated Code';
    
    // Default params from select dropdown
    const typeVal = dom.algoSelect.value;
    let { algo, digits, period } = parseTypeParams(typeVal);
    
    const parsed = parseOtpAuthUri(rawVal);
    if (parsed) {
      secret = parsed.secret;
      issuer = parsed.issuer;
      label = parsed.label;
      // Overwrite params with values parsed from URI
      algo = parsed.algo;
      digits = parsed.digits;
      period = parsed.period;
      
      // Update select dropdown value to match parsed URI parameters
      const mappedVal = getDropdownValueFromParams(algo, digits, period);
      if (dom.algoSelect.querySelector(`option[value="${mappedVal}"]`)) {
        dom.algoSelect.value = mappedVal;
      }
    }
    
    // Validate base32
    try {
      base32ToBytes(secret);
    } catch (e) {
      triggerAlert('密钥无效', e.message);
      return;
    }
    
    // Save to globals
    activeOtpSecret = secret;
    activeOtpIssuer = issuer;
    activeOtpLabel = label;
    
    // Setup and display OTP Card UI
    dom.otpIssuer.textContent = activeOtpIssuer;
    dom.otpLabel.textContent = activeOtpLabel;
    dom.otpOutputCard.style.display = 'flex';
    
    // Clear old loop if active
    if (currentOtpInterval) clearInterval(currentOtpInterval);
    
    // Start active loop
    updateOtpDisplay();
    currentOtpInterval = setInterval(updateOtpDisplay, 1000);
    
    // Check if auto-save is enabled
    if (autoSaveEnabled) {
      await autoSaveRecord(secret, issuer, label, algo, digits, period);
    }
  }

  // Background Loop Tick
  async function updateOtpDisplay() {
    if (!activeOtpSecret) return;
    
    const typeVal = dom.algoSelect.value;
    const params = parseTypeParams(typeVal);
    
    const res = await calculateTOTP(activeOtpSecret, params.period, params.digits, params.algo);
    dom.otpCode.textContent = res.code;
    dom.timerText.textContent = res.timeLeft;
    
    // Update progress circle indicator (SVG dashoffset)
    const radius = 15;
    const circumference = 2 * Math.PI * radius; // ~94.24
    const offset = circumference - (res.timeLeft / params.period) * circumference;
    dom.timerProgress.style.strokeDashoffset = offset;
    
    // Visual warning when time is low (< 6s)
    if (res.timeLeft <= 5) {
      dom.timerProgress.style.stroke = 'var(--danger)';
    } else {
      dom.timerProgress.style.stroke = 'var(--accent-primary)';
    }

    // Update dynamic description text for period
    const descEl = dom.otpOutputCard.querySelector('.timer-desc');
    if (descEl) {
      descEl.textContent = `验证码每 ${params.period} 秒更新一次`;
    }
  }

  // Auto save helper
  async function autoSaveRecord(secret, issuer, label, algo, digits, period) {
    if (!isUnlocked) {
      // Prompt user to enable or unlock secure storage first
      const rawVault = localStorage.getItem(STORAGE_VAULT_KEY);
      if (!rawVault) {
        triggerConfirm('启用安全存储', '您开启了自动保存，但未配置本地安全存储。是否现在设置主密码来开启加密历史记录？', () => {
          openModal(dom.setupModal);
        });
      } else {
        triggerConfirm('解锁历史记录', '您开启了自动保存，但历史记录当前已锁定。是否输入主密码解锁？', () => {
          dom.unlockPasswordInput.value = '';
          dom.unlockErrorMsg.style.display = 'none';
          openModal(dom.unlockModal);
        });
      }
      // Temporarily revert toggle to avoid loops
      dom.autoSaveToggle.checked = false;
      autoSaveEnabled = false;
      localStorage.setItem(STORAGE_AUTOSAVE_KEY, 'false');
      return;
    }
    
    // If vault is unlocked, merge to array
    const exists = vaultData.some(item => 
      item.secret.replace(/\s+/g, '') === secret.replace(/\s+/g, '') &&
      (item.algo || 'SHA-1') === algo &&
      (item.digits || 6) === digits &&
      (item.period || 30) === period
    );
    
    if (!exists) {
      vaultData.push({
        id: Date.now() + '_' + Math.random().toString(36).substr(2, 9),
        secret: secret,
        issuer: issuer,
        label: label,
        remark: '',
        starred: false,
        createdTime: Date.now(),
        algo: algo,
        digits: digits,
        period: period
      });
      await saveVaultToDisk();
      renderRecords();
    }
  }

  // Active records countdown loop
  setInterval(async () => {
    if (!isUnlocked || !expandedRecordId) return;
    
    const record = vaultData.find(d => d.id === expandedRecordId);
    if (!record) return;
    
    const res = await calculateTOTP(record.secret, record.period || 30, record.digits || 6, record.algo || 'SHA-1');
    
    const activeBox = dom.recordsContainer.querySelector('.record-item.expanded .record-otp-box');
    if (activeBox) {
      const codeSpan = activeBox.querySelector('.record-otp-code');
      const secText = activeBox.querySelector('.record-timer-sec');
      
      if (codeSpan) codeSpan.textContent = res.code;
      if (secText) secText.textContent = res.timeLeft;
    }
  }, 1000);

  // ==================== EVENT LISTENERS ====================
  // Input utilities
  dom.clearInputBtn.addEventListener('click', () => {
    dom.secretInput.value = '';
    dom.secretInput.focus();
  });

  // Password Setup input meter check
  dom.setupPasswordInput.addEventListener('input', () => {
    const val = dom.setupPasswordInput.value;
    const strength = estimatePasswordStrength(val);
    updateStrengthUI(strength);
  });

  // Setup modal submit
  dom.confirmSetupBtn.addEventListener('click', () => {
    const val = dom.setupPasswordInput.value;
    const conf = dom.setupPasswordConfirm.value;
    
    if (!val) {
      triggerAlert('提示', '主密码不能为空！');
      return;
    }
    
    if (val !== conf) {
      triggerAlert('提示', '两次输入的主密码不一致！');
      return;
    }
    
    if (val.length < 6) {
      triggerAlert('提示', '为了保障安全，主密码长度至少需要 6 位！');
      return;
    }
    
    closeActiveModal();
    setupMasterPassword(val);
  });

  // Unlock submit
  dom.confirmUnlockBtn.addEventListener('click', async () => {
    const val = dom.unlockPasswordInput.value;
    if (!val) {
      dom.unlockErrorMsg.textContent = '主密码不能为空！';
      dom.unlockErrorMsg.style.display = 'block';
      return;
    }
    
    const success = await unlockVault(val);
    if (success) {
      dom.unlockPasswordInput.value = '';
      closeActiveModal();
    } else {
      dom.unlockErrorMsg.textContent = '主密码错误，解密失败！';
      dom.unlockErrorMsg.style.display = 'block';
      dom.unlockPasswordInput.value = '';
      dom.unlockPasswordInput.focus();
    }
  });

  // Trigger unlock when pressing Enter in password input
  dom.unlockPasswordInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
      dom.confirmUnlockBtn.click();
    }
  });
  dom.setupPasswordConfirm.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
      dom.confirmSetupBtn.click();
    }
  });

  // Theme toggle click
  dom.themeToggleBtn.addEventListener('click', () => {
    toggleTheme();
  });

  // Lock status toggle
  dom.lockBtn.addEventListener('click', () => {
    if (isUnlocked) {
      lockVault();
      triggerAlert('已锁定', '历史记录已安全加锁加密存储。');
    } else {
      dom.unlockPasswordInput.value = '';
      dom.unlockErrorMsg.style.display = 'none';
      openModal(dom.unlockModal);
    }
  });

  dom.setupMasterBtn.addEventListener('click', () => {
    dom.setupPasswordInput.value = '';
    dom.setupPasswordConfirm.value = '';
    updateStrengthUI(0);
    openModal(dom.setupModal);
  });

  // Tabs toggle
  dom.tabHistory.addEventListener('click', () => {
    dom.tabHistory.classList.add('active');
    dom.tabFavorites.classList.remove('active');
    activeTab = 'history';
    renderRecords();
  });

  dom.tabFavorites.addEventListener('click', () => {
    dom.tabHistory.classList.remove('active');
    dom.tabFavorites.classList.add('active');
    activeTab = 'favorites';
    renderRecords();
  });

  // Search input
  dom.recordSearch.addEventListener('input', () => {
    searchQuery = dom.recordSearch.value.trim();
    renderRecords();
  });

  // Auto save setting toggle
  dom.autoSaveToggle.addEventListener('change', () => {
    autoSaveEnabled = dom.autoSaveToggle.checked;
    localStorage.setItem(STORAGE_AUTOSAVE_KEY, autoSaveEnabled.toString());
    
    if (autoSaveEnabled && !isUnlocked) {
      // Verify vault unlocking/setup
      autoSaveRecord('', '', '');
    }
  });

  // Export handlers
  dom.exportBtn.addEventListener('click', () => {
    if (!isUnlocked) {
      triggerAlert('提示', '请先解锁历史记录才能导出数据！');
      return;
    }
    dom.exportPasswordInput.value = '';
    dom.exportPasswordConfirm.value = '';
    dom.exportErrorMsg.style.display = 'none';
    openModal(dom.exportModal);
  });

  dom.confirmExportBtn.addEventListener('click', () => {
    const val = dom.exportPasswordInput.value;
    const conf = dom.exportPasswordConfirm.value;
    
    if (!val) {
      dom.exportErrorMsg.textContent = '导出加密密码不能为空！';
      dom.exportErrorMsg.style.display = 'block';
      return;
    }
    if (val.length < 6) {
      dom.exportErrorMsg.textContent = '为了保障备份安全，导出加密密码长度至少需要 6 位！';
      dom.exportErrorMsg.style.display = 'block';
      return;
    }
    if (val !== conf) {
      dom.exportErrorMsg.textContent = '两次输入的加密密码不一致！';
      dom.exportErrorMsg.style.display = 'block';
      return;
    }
    
    performExport(val);
  });

  // Import handlers
  dom.importBtn.addEventListener('click', () => {
    if (!isUnlocked) {
      triggerAlert('提示', '请先解锁您的本地仓库才能进行导入合并！');
      return;
    }
    dom.importFileInput.value = '';
    dom.importPasswordInput.value = '';
    dom.importErrorMsg.style.display = 'none';
    openModal(dom.importModal);
  });

  dom.confirmImportBtn.addEventListener('click', () => {
    const file = dom.importFileInput.files[0];
    const password = dom.importPasswordInput.value;
    
    if (!file) {
      dom.importErrorMsg.textContent = '请先选择需要导入的备份文件。';
      dom.importErrorMsg.style.display = 'block';
      return;
    }
    if (!password) {
      dom.importErrorMsg.textContent = '请输入解密密码。';
      dom.importErrorMsg.style.display = 'block';
      return;
    }
    
    performImport(file, password);
  });

  // Close modals
  document.querySelectorAll('.modal-close-btn, .modal-cancel').forEach(btn => {
    btn.addEventListener('click', closeActiveModal);
  });

  dom.modalBackdrop.addEventListener('click', closeActiveModal);

  // Generate codes click
  dom.generateBtn.addEventListener('click', () => {
    triggerMainGeneration();
  });
  dom.secretInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
      triggerMainGeneration();
    }
  });

  // Copy code click
  dom.copyOtpBtn.addEventListener('click', () => {
    const code = dom.otpCode.textContent.replace(/\s+/g, '');
    if (!code || code === '000000') return;
    
    copyTextToClipboard(code, () => {
      const originalText = dom.copyOtpBtn.textContent;
      dom.copyOtpBtn.textContent = '已复制!';
      dom.copyOtpBtn.style.borderColor = 'var(--success)';
      dom.copyOtpBtn.style.color = 'var(--success)';
      
      setTimeout(() => {
        dom.copyOtpBtn.textContent = originalText;
        dom.copyOtpBtn.style.borderColor = '';
        dom.copyOtpBtn.style.color = '';
      }, 1500);
    });
  });

  // Clear all cache handlers
  dom.clearVaultBtn.addEventListener('click', () => {
    dom.clearConfirmInput.value = '';
    dom.clearErrorMsg.style.display = 'none';
    dom.confirmClearBtn.disabled = true;
    openModal(dom.clearVaultModal);
  });

  dom.clearConfirmInput.addEventListener('input', () => {
    const val = dom.clearConfirmInput.value.trim();
    if (val === '确认清除所有数据') {
      dom.confirmClearBtn.disabled = false;
      dom.clearErrorMsg.style.display = 'none';
    } else if (val === '') {
      dom.confirmClearBtn.disabled = true;
      dom.clearErrorMsg.style.display = 'none';
    } else if (!'确认清除所有数据'.startsWith(val)) {
      dom.confirmClearBtn.disabled = true;
      dom.clearErrorMsg.style.display = 'block';
    } else {
      dom.confirmClearBtn.disabled = true;
      dom.clearErrorMsg.style.display = 'none';
    }
  });

  dom.confirmClearBtn.addEventListener('click', () => {
    const val = dom.clearConfirmInput.value.trim();
    if (val !== '确认清除所有数据') {
      dom.clearErrorMsg.style.display = 'block';
      return;
    }

    // 仅清除 2FA 自身缓存键，不误伤同源主站配置
    localStorage.removeItem(STORAGE_VAULT_KEY);
    localStorage.removeItem(STORAGE_AUTOSAVE_KEY);
    localStorage.removeItem(THEME_KEY);
    sessionStorage.removeItem('_2fa_session_password');

    // Reset memory state
    vaultData = [];
    vaultKey = null;
    isUnlocked = false;
    expandedRecordId = null;
    activeOtpSecret = '';
    activeOtpIssuer = '';
    activeOtpLabel = '';
    autoSaveEnabled = false;

    // Reset UI states
    dom.autoSaveToggle.checked = false;
    dom.otpOutputCard.style.display = 'none';
    if (currentOtpInterval) {
      clearInterval(currentOtpInterval);
      currentOtpInterval = null;
    }
    dom.secretInput.value = '';

    closeActiveModal();
    init(); // Reinitialize app lock/storage status
    triggerAlert('清除成功', '已清空浏览器本地的所有缓存数据与安全配置。');
  });

  // ==================== APP INITIALIZATION ====================
  async function init() {
    // 0. Initialize theme from localStorage
    initTheme();

    // 1. Read autosave setting
    const savedAutoSave = localStorage.getItem(STORAGE_AUTOSAVE_KEY);
    if (savedAutoSave === 'true') {
      autoSaveEnabled = true;
      dom.autoSaveToggle.checked = true;
    } else {
      autoSaveEnabled = false;
      dom.autoSaveToggle.checked = false;
    }
    
    // 2. 启动时默认锁定，并清理历史遗留的明文会话密码
    sessionStorage.removeItem('_2fa_session_password');
    lockVault();

    // 3. 检测安全上下文 (Web Crypto API 仅在 HTTPS 或 localhost 下可用)
    if (!window.crypto || !window.crypto.subtle) {
      triggerAlert('环境限制提示', '当前页面未处于 HTTPS 或 localhost 安全上下文，浏览器已禁用 Web Crypto 加密接口，验证码生成与本地加密存储将无法工作。请使用 HTTPS 访问本工具。');
    }
  }

  init();

})();
