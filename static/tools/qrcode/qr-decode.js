/* Pure-JS Offline QR Code Decoder (reuses _QRInternal tables from qr-core.js) */
(function(global) {
	'use strict';

	var ALPHANUM = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

	function toGrayscale(imageData) {
		var d = imageData.data, w = imageData.width, h = imageData.height;
		var gray = new Uint8Array(w * h);
		for (var i = 0, j = 0; i < gray.length; i++, j += 4) {
			var a = d[j + 3];
			if (a < 255) {
				var af = a / 255;
				var r = d[j] * af + 255 * (1 - af);
				var g = d[j + 1] * af + 255 * (1 - af);
				var b = d[j + 2] * af + 255 * (1 - af);
				gray[i] = (77 * r + 150 * g + 29 * b) >> 8;
			} else {
				gray[i] = (77 * d[j] + 150 * d[j + 1] + 29 * d[j + 2]) >> 8;
			}
		}
		return gray;
	}

	function otsuThreshold(gray) {
		var hist = new Int32Array(256);
		for (var i = 0; i < gray.length; i++) hist[gray[i]]++;
		var total = gray.length, sum = 0;
		for (var t = 0; t < 256; t++) sum += t * hist[t];
		var sumB = 0, wB = 0, maxVar = -1, best = 128;
		for (var k = 0; k < 256; k++) {
			wB += hist[k];
			if (!wB) continue;
			var wF = total - wB;
			if (!wF) break;
			sumB += k * hist[k];
			var mB = sumB / wB;
			var mF = (sum - sumB) / wF;
			var v = wB * wF * (mB - mF) * (mB - mF);
			if (v > maxVar) { maxVar = v; best = k; }
		}
		return best;
	}

	function binarizeGlobal(gray, w, h, thresh, invert) {
		var bin = new Uint8Array(w * h);
		for (var i = 0; i < gray.length; i++) {
			var dark = gray[i] <= thresh ? 1 : 0;
			bin[i] = invert ? (1 - dark) : dark;
		}
		return bin;
	}

	function binarizeAdaptive(gray, w, h, invert) {
		var bs = 8;
		var bw = Math.ceil(w / bs), bh = Math.ceil(h / bs);
		var bMean = new Uint8Array(bw * bh);
		for (var by = 0; by < bh; by++) {
			var y0 = by * bs, y1 = Math.min(h, y0 + bs);
			for (var bx = 0; bx < bw; bx++) {
				var x0 = bx * bs, x1 = Math.min(w, x0 + bs);
				var sum = 0, min = 255, max = 0, cnt = 0;
				for (var y = y0; y < y1; y++) {
					var off = y * w;
					for (var x = x0; x < x1; x++) {
						var v = gray[off + x];
						sum += v;
						if (v < min) min = v;
						if (v > max) max = v;
						cnt++;
					}
				}
				var avg = sum / cnt;
				if (max - min <= 24) avg = min / 2;
				bMean[by * bw + bx] = avg;
			}
		}
		var bin = new Uint8Array(w * h);
		for (var by2 = 0; by2 < bh; by2++) {
			var y0b = by2 * bs, y1b = Math.min(h, y0b + bs);
			var ry0 = Math.max(0, by2 - 2), ry1 = Math.min(bh - 1, by2 + 2);
			for (var bx2 = 0; bx2 < bw; bx2++) {
				var x0b = bx2 * bs, x1b = Math.min(w, x0b + bs);
				var rx0 = Math.max(0, bx2 - 2), rx1 = Math.min(bw - 1, bx2 + 2);
				var s = 0, c = 0;
				for (var r = ry0; r <= ry1; r++) {
					for (var col = rx0; col <= rx1; col++) { s += bMean[r * bw + col]; c++; }
				}
				var thr = s / c;
				for (var y2 = y0b; y2 < y1b; y2++) {
					var off2 = y2 * w;
					for (var x2 = x0b; x2 < x1b; x2++) {
						var dark = gray[off2 + x2] <= thr ? 1 : 0;
						bin[off2 + x2] = invert ? (1 - dark) : dark;
					}
				}
			}
		}
		return bin;
	}

	function checkRatio(counts) {
		var total = counts[0] + counts[1] + counts[2] + counts[3] + counts[4];
		if (total < 7) return false;
		var mod = total / 7;
		var tol = mod * 0.55;
		return Math.abs(counts[0] - mod) < tol &&
			Math.abs(counts[1] - mod) < tol &&
			Math.abs(counts[2] - 3 * mod) < 3 * tol &&
			Math.abs(counts[3] - mod) < tol &&
			Math.abs(counts[4] - mod) < tol;
	}

	function centerFromEnd(counts, end) {
		return (end - counts[4] - counts[3]) - counts[2] / 2;
	}

	function crossCheckVertical(bin, w, h, startY, centerX, maxCount, origTotal) {
		var c = [0, 0, 0, 0, 0];
		var x = Math.round(centerX);
		if (x < 0 || x >= w) return NaN;
		var y = startY;
		while (y >= 0 && bin[y * w + x]) { c[2]++; y--; }
		if (y < 0) return NaN;
		while (y >= 0 && !bin[y * w + x] && c[1] <= maxCount) { c[1]++; y--; }
		if (y < 0 || c[1] > maxCount) return NaN;
		while (y >= 0 && bin[y * w + x] && c[0] <= maxCount) { c[0]++; y--; }
		if (c[0] > maxCount) return NaN;

		y = startY + 1;
		while (y < h && bin[y * w + x]) { c[2]++; y++; }
		if (y >= h) return NaN;
		while (y < h && !bin[y * w + x] && c[3] < maxCount) { c[3]++; y++; }
		if (y >= h || c[3] >= maxCount) return NaN;
		while (y < h && bin[y * w + x] && c[4] < maxCount) { c[4]++; y++; }
		if (c[4] >= maxCount) return NaN;

		var total = c[0] + c[1] + c[2] + c[3] + c[4];
		if (5 * Math.abs(total - origTotal) >= 2 * origTotal) return NaN;
		return checkRatio(c) ? centerFromEnd(c, y) : NaN;
	}

	function crossCheckHorizontal(bin, w, h, startX, centerY, maxCount, origTotal) {
		var c = [0, 0, 0, 0, 0];
		var y = Math.round(centerY);
		if (y < 0 || y >= h) return NaN;
		var off = y * w;
		var x = startX;
		while (x >= 0 && bin[off + x]) { c[2]++; x--; }
		if (x < 0) return NaN;
		while (x >= 0 && !bin[off + x] && c[1] <= maxCount) { c[1]++; x--; }
		if (x < 0 || c[1] > maxCount) return NaN;
		while (x >= 0 && bin[off + x] && c[0] <= maxCount) { c[0]++; x--; }
		if (c[0] > maxCount) return NaN;

		x = startX + 1;
		while (x < w && bin[off + x]) { c[2]++; x++; }
		if (x >= w) return NaN;
		while (x < w && !bin[off + x] && c[3] < maxCount) { c[3]++; x++; }
		if (x >= w || c[3] >= maxCount) return NaN;
		while (x < w && bin[off + x] && c[4] < maxCount) { c[4]++; x++; }
		if (c[4] >= maxCount) return NaN;

		var total = c[0] + c[1] + c[2] + c[3] + c[4];
		if (5 * Math.abs(total - origTotal) >= origTotal) return NaN;
		return checkRatio(c) ? centerFromEnd(c, x) : NaN;
	}

	function findFinderPatterns(bin, w, h) {
		var skip = Math.max(1, Math.min(3, Math.floor(h / 220)));
		var centers = [];

		function handlePossible(counts, y, x) {
			var total = counts[0] + counts[1] + counts[2] + counts[3] + counts[4];
			var cx = centerFromEnd(counts, x);
			var cy = crossCheckVertical(bin, w, h, y, cx, counts[2], total);
			if (isNaN(cy)) return;
			cx = crossCheckHorizontal(bin, w, h, Math.round(cx), cy, counts[2], total);
			if (isNaN(cx)) return;
			var modSize = total / 7;
			for (var i = 0; i < centers.length; i++) {
				var p = centers[i];
				if (Math.abs(p.x - cx) <= modSize * 1.5 && Math.abs(p.y - cy) <= modSize * 1.5 &&
					Math.abs(p.mod - modSize) <= Math.max(1, modSize * 0.5)) {
					var n = p.count + 1;
					p.x = (p.x * p.count + cx) / n;
					p.y = (p.y * p.count + cy) / n;
					p.mod = (p.mod * p.count + modSize) / n;
					p.count = n;
					return;
				}
			}
			centers.push({ x: cx, y: cy, mod: modSize, count: 1 });
		}

		for (var y = skip - 1; y < h; y += skip) {
			var counts = [0, 0, 0, 0, 0];
			var state = 0;
			var off = y * w;
			for (var x = 0; x < w; x++) {
				if (bin[off + x]) {
					if ((state & 1) === 1) state++;
					counts[state]++;
				} else {
					if ((state & 1) === 0) {
						if (state === 4) {
							if (checkRatio(counts)) {
								handlePossible(counts, y, x);
								counts = [0, 0, 0, 0, 0];
								state = 0;
							} else {
								counts[0] = counts[2]; counts[1] = counts[3]; counts[2] = counts[4];
								counts[3] = 1; counts[4] = 0;
								state = 3;
							}
						} else {
							state++;
							counts[state]++;
						}
					} else {
						counts[state]++;
					}
				}
			}
			if (checkRatio(counts)) handlePossible(counts, y, w);
		}

		centers.sort(function(a, b) { return b.count - a.count; });
		if (centers.length < 3) return null;

		var top = centers.slice(0, Math.min(12, centers.length));
		var bestTriple = null, bestScore = Infinity;
		for (var i = 0; i < top.length; i++) {
			for (var j = i + 1; j < top.length; j++) {
				for (var k = j + 1; k < top.length; k++) {
					var pts = [top[i], top[j], top[k]];
					var mAvg = (pts[0].mod + pts[1].mod + pts[2].mod) / 3;
					var modDiff = Math.max(Math.abs(pts[0].mod - mAvg), Math.abs(pts[1].mod - mAvg), Math.abs(pts[2].mod - mAvg)) / mAvg;
					if (modDiff > 0.35) continue;

					var d01 = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
					var d12 = Math.hypot(pts[1].x - pts[2].x, pts[1].y - pts[2].y);
					var d20 = Math.hypot(pts[2].x - pts[0].x, pts[2].y - pts[0].y);
					var ds = [d01, d12, d20].sort(function(a, b) { return a - b; });
					if (ds[0] < mAvg * 10) continue;
					var legErr = Math.abs(ds[1] - ds[0]) / ds[0];
					var hypErr = Math.abs(ds[2] - ds[0] * Math.SQRT2) / ds[2];
					if (legErr > 0.25 || hypErr > 0.25) continue;
					var score = legErr + hypErr + modDiff - Math.log(pts[0].count + pts[1].count + pts[2].count) * 0.05;
					if (score < bestScore) { bestScore = score; bestTriple = pts; }
				}
			}
		}
		if (!bestTriple) return null;

		// 确定 TL (直角顶点), TR, BL
		var a = bestTriple[0], b = bestTriple[1], c = bestTriple[2];
		var dab = Math.hypot(a.x - b.x, a.y - b.y);
		var dbc = Math.hypot(b.x - c.x, b.y - c.y);
		var dca = Math.hypot(c.x - a.x, c.y - a.y);
		var tl, p1, p2;
		if (dbc >= dab && dbc >= dca) { tl = a; p1 = b; p2 = c; }
		else if (dca >= dab && dca >= dbc) { tl = b; p1 = a; p2 = c; }
		else { tl = c; p1 = a; p2 = b; }

		// 在屏幕坐标系 (y向下) 中，(TR - TL) x (BL - TL) > 0
		var cross = (p1.x - tl.x) * (p2.y - tl.y) - (p1.y - tl.y) * (p2.x - tl.x);
		var tr = cross > 0 ? p1 : p2;
		var bl = cross > 0 ? p2 : p1;
		return { tl: tl, tr: tr, bl: bl };
	}

	function findAlignmentPattern(bin, w, h, estX, estY, modSize) {
		var r = Math.max(8, Math.round(modSize * 5));
		var x0 = Math.max(0, Math.round(estX - r)), x1 = Math.min(w - 1, Math.round(estX + r));
		var y0 = Math.max(0, Math.round(estY - r)), y1 = Math.min(h - 1, Math.round(estY + r));
		var best = null, bestDist = Infinity;

		// 查找白-黑-白 (1:1:1) 中心黑块
		for (var yy = y0; yy <= y1; yy++) {
			var off2 = yy * w;
			var runs = [0, 0, 0], s = 0;
			for (var xx = x0; xx <= x1; xx++) {
				var dark = bin[off2 + xx];
				if (!dark) {
					if (s === 0) runs[0]++;
					else if (s === 1) { s = 2; runs[2] = 1; }
					else runs[2]++;
				} else {
					if (s === 0) {
						if (runs[0] > 0) { s = 1; runs[1] = 1; }
					} else if (s === 1) {
						runs[1]++;
					} else {
						var sum = runs[0] + runs[1] + runs[2];
						var u = sum / 3;
						if (Math.abs(u - modSize) < modSize * 0.55 &&
							Math.abs(runs[0] - u) < u * 0.6 && Math.abs(runs[1] - u) < u * 0.6 && Math.abs(runs[2] - u) < u * 0.6) {
							var cx2 = xx - runs[2] - runs[1] / 2;
							// 垂直验证：中心必须为黑且上下有白环
							var rx = Math.round(cx2);
							var up = yy, dn = yy;
							while (up >= y0 && bin[up * w + rx]) up--;
							while (dn <= y1 && bin[dn * w + rx]) dn++;
							var vh = dn - up - 1;
							if (Math.abs(vh - modSize) < modSize * 0.65) {
								var cy2 = (up + dn) / 2;
								var dist = Math.hypot(cx2 - estX, cy2 - estY);
								if (dist < bestDist) { bestDist = dist; best = { x: cx2, y: cy2 }; }
							}
						}
						runs = [runs[2], 1, 0];
						s = 1;
					}
				}
			}
		}
		return best;
	}

	function solveLinear8(A, b) {
		var n = 8;
		var M = [];
		for (var i = 0; i < n; i++) M.push(A[i].concat([b[i]]));
		for (var col = 0; col < n; col++) {
			var piv = col;
			for (var r = col + 1; r < n; r++) {
				if (Math.abs(M[r][col]) > Math.abs(M[piv][col])) piv = r;
			}
			if (Math.abs(M[piv][col]) < 1e-12) return null;
			var tmp = M[col]; M[col] = M[piv]; M[piv] = tmp;
			var div = M[col][col];
			for (var j = col; j <= n; j++) M[col][j] /= div;
			for (var r2 = 0; r2 < n; r2++) {
				if (r2 === col) continue;
				var f = M[r2][col];
				for (var j2 = col; j2 <= n; j2++) M[r2][j2] -= f * M[col][j2];
			}
		}
		var out = [];
		for (var k = 0; k < n; k++) out.push(M[k][n]);
		return out;
	}

	function computeHomography(src, dst) {
		var A = [], b = [];
		for (var i = 0; i < 4; i++) {
			var sx = src[i][0], sy = src[i][1], dx = dst[i][0], dy = dst[i][1];
			A.push([sx, sy, 1, 0, 0, 0, -dx * sx, -dx * sy]); b.push(dx);
			A.push([0, 0, 0, sx, sy, 1, -dy * sx, -dy * sy]); b.push(dy);
		}
		var h = solveLinear8(A, b);
		if (!h) return null;
		return function(x, y) {
			var d = h[6] * x + h[7] * y + 1;
			return [(h[0] * x + h[1] * y + h[2]) / d, (h[3] * x + h[4] * y + h[5]) / d];
		};
	}

	function computeAffine(tl, tr, bl, dim) {
		var span = dim - 7;
		return function(x, y) {
			var u = (x - 3.5) / span;
			var v = (y - 3.5) / span;
			return [
				tl.x + u * (tr.x - tl.x) + v * (bl.x - tl.x),
				tl.y + u * (tr.y - tl.y) + v * (bl.y - tl.y)
			];
		};
	}

	function sampleGrid(bin, w, h, dim, mapFn) {
		var mat = Array(dim);
		for (var r = 0; r < dim; r++) {
			var row = new Uint8Array(dim);
			for (var c = 0; c < dim; c++) {
				var pt = mapFn(c + 0.5, r + 0.5);
				var px = Math.round(pt[0]), py = Math.round(pt[1]);
				if (px >= 0 && px < w && py >= 0 && py < h) row[c] = bin[py * w + px];
				else row[c] = 0;
			}
			mat[r] = row;
		}
		return mat;
	}

	function popcount(n) {
		var c = 0;
		while (n) { n &= n - 1; c++; }
		return c;
	}

	function readFormatInfo(mat, util) {
		var dim = mat.length;
		// Copy 1: around top-left finder
		var b1 = 0;
		var coords1 = [
			[8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
			[7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]
		];
		for (var i = 0; i < 15; i++) {
			b1 = (b1 << 1) | mat[coords1[i][0]][coords1[i][1]];
		}
		// Copy 2: bottom-left + top-right
		var b2 = 0;
		for (var r = dim - 1; r >= dim - 7; r--) b2 = (b2 << 1) | mat[r][8];
		for (var c = dim - 8; c < dim; c++) b2 = (b2 << 1) | mat[8][c];

		var bestVal = -1, bestDist = 4;
		for (var v = 0; v < 32; v++) {
			var code = util.getBCHTypeInfo(v);
			var d1 = popcount(b1 ^ code);
			if (d1 < bestDist) { bestDist = d1; bestVal = v; }
			var d2 = popcount(b2 ^ code);
			if (d2 < bestDist) { bestDist = d2; bestVal = v; }
		}
		if (bestVal < 0) return null;
		return { ecLevel: (bestVal >> 3) & 3, mask: bestVal & 7 };
	}

	function buildFunctionMask(version, util) {
		var dim = version * 4 + 17;
		var fm = Array(dim);
		for (var r = 0; r < dim; r++) fm[r] = new Uint8Array(dim);

		function markRect(r0, c0, h, w) {
			for (var r = Math.max(0, r0); r < Math.min(dim, r0 + h); r++) {
				for (var c = Math.max(0, c0); c < Math.min(dim, c0 + w); c++) fm[r][c] = 1;
			}
		}
		// Finders + separators + format info
		markRect(0, 0, 9, 9);
		markRect(0, dim - 8, 9, 8);
		markRect(dim - 8, 0, 8, 9);
		// Timing
		for (var i = 0; i < dim; i++) { fm[6][i] = 1; fm[i][6] = 1; }
		// Alignment patterns
		var pos = util.getPatternPosition(version);
		for (var a = 0; a < pos.length; a++) {
			for (var b = 0; b < pos.length; b++) {
				var ar = pos[a], ac = pos[b];
				if ((ar < 9 && ac < 9) || (ar < 9 && ac > dim - 9) || (ar > dim - 9 && ac < 9)) continue;
				markRect(ar - 2, ac - 2, 5, 5);
			}
		}
		// Version info (version >= 7)
		if (version >= 7) {
			markRect(0, dim - 11, 6, 3);
			markRect(dim - 11, 0, 3, 6);
		}
		return fm;
	}

	function readCodewords(mat, version, maskPattern, util) {
		var dim = mat.length;
		var fm = buildFunctionMask(version, util);
		var bytes = [];
		var curByte = 0, bitCnt = 0;
		var up = true;

		for (var col = dim - 1; col > 0; col -= 2) {
			if (col === 6) col--;
			for (var i = 0; i < dim; i++) {
				var row = up ? (dim - 1 - i) : i;
				for (var dx = 0; dx < 2; dx++) {
					var c = col - dx;
					if (!fm[row][c]) {
						var bit = mat[row][c] ^ (util.getMask(maskPattern, row, c) ? 1 : 0);
						curByte = (curByte << 1) | bit;
						bitCnt++;
						if (bitCnt === 8) {
							bytes.push(curByte);
							curByte = 0;
							bitCnt = 0;
						}
					}
				}
			}
			up = !up;
		}
		return bytes;
	}

	// Reed-Solomon GF(256) 纠错 (Berlekamp-Massey + Chien + Forney)
	function rsCorrect(block, ecLen, math) {
		var n = block.length;
		var gfMul = function(a, b) { return (a === 0 || b === 0) ? 0 : math.gexp(math.glog(a) + math.glog(b)); };
		var gfInv = function(a) { return math.gexp(255 - math.glog(a)); };

		var syn = new Array(ecLen);
		var hasErr = false;
		for (var i = 0; i < ecLen; i++) {
			var evalVal = 0;
			var alpha = math.gexp(i);
			for (var j = 0; j < n; j++) {
				evalVal = gfMul(evalVal, alpha) ^ block[j];
			}
			syn[i] = evalVal;
			if (evalVal !== 0) hasErr = true;
		}
		if (!hasErr) return true;

		// Berlekamp-Massey
		var C = [1], B = [1];
		var L = 0, m = 1, b = 1;
		for (var r = 0; r < ecLen; r++) {
			var d = syn[r];
			for (var k = 1; k <= L; k++) {
				if (k < C.length) d ^= gfMul(C[k], syn[r - k]);
			}
			if (d === 0) {
				m++;
			} else {
				var T = C.slice();
				var coef = gfMul(d, gfInv(b));
				while (C.length < B.length + m) C.push(0);
				for (var q = 0; q < B.length; q++) {
					C[q + m] ^= gfMul(coef, B[q]);
				}
				if (2 * L <= r) {
					L = r + 1 - L;
					B = T;
					b = d;
					m = 1;
				} else {
					m++;
				}
			}
		}
		if (L > Math.floor(ecLen / 2)) return false;

		// Chien search: find roots of C(x) = 0 -> x = alpha^{-pos}
		var errPos = [];
		for (var pos = 0; pos < n; pos++) {
			var xInv = math.gexp(255 - pos); // alpha^{-pos}
			var sum = 0, xPow = 1;
			for (var ci = 0; ci < C.length; ci++) {
				sum ^= gfMul(C[ci], xPow);
				xPow = gfMul(xPow, xInv);
			}
			if (sum === 0) errPos.push(n - 1 - pos);
		}
		if (errPos.length !== L) return false;

		// Error evaluator polynomial Omega(x) = S(x) * C(x) mod x^{ecLen}
		var omega = new Array(ecLen).fill(0);
		for (var oi = 0; oi < ecLen; oi++) {
			var acc = 0;
			for (var oj = 0; oj <= oi && oj < C.length; oj++) {
				acc ^= gfMul(C[oj], syn[oi - oj]);
			}
			omega[oi] = acc;
		}

		// Forney algorithm
		for (var ei = 0; ei < errPos.length; ei++) {
			var idx = errPos[ei];
			var power = n - 1 - idx;
			var xInv2 = math.gexp(255 - power);
			var num = 0, xp = 1;
			for (var wi = 0; wi < omega.length; wi++) {
				num ^= gfMul(omega[wi], xp);
				xp = gfMul(xp, xInv2);
			}
			// Formal derivative C'(x) in char 2: only odd powers survive
			var den = 0, xp2 = 1;
			var xInvSq = gfMul(xInv2, xInv2);
			for (var di = 1; di < C.length; di += 2) {
				den ^= gfMul(C[di], xp2);
				xp2 = gfMul(xp2, xInvSq);
			}
			if (den === 0) return false;
			var mag = gfMul(math.gexp(power), gfMul(num, gfInv(den)));
			block[idx] ^= mag;
		}
		return true;
	}

	function decodeBitStream(dataBytes, version, util) {
		var bitPos = 0, totalBits = dataBytes.length * 8;
		function readBits(n) {
			if (bitPos + n > totalBits) return -1;
			var val = 0;
			for (var i = 0; i < n; i++) {
				var byteIdx = bitPos >> 3;
				var shift = 7 - (bitPos & 7);
				val = (val << 1) | ((dataBytes[byteIdx] >> shift) & 1);
				bitPos++;
			}
			return val;
		}

		var out = '';
		var rawBytes = [];
		function flushBytes() {
			if (!rawBytes.length) return;
			var u8 = new Uint8Array(rawBytes);
			try {
				out += new TextDecoder('utf-8', { fatal: true }).decode(u8);
			} catch (e) {
				try {
					out += new TextDecoder('gb18030').decode(u8);
				} catch (e2) {
					for (var i = 0; i < u8.length; i++) out += String.fromCharCode(u8[i]);
				}
			}
			rawBytes = [];
		}

		while (bitPos + 4 <= totalBits) {
			var mode = readBits(4);
			if (mode === 0) break;
			if (mode === 7) {
				// ECI
				var eci = readBits(8);
				if ((eci & 0x80) !== 0) {
					if ((eci & 0xC0) === 0x80) readBits(8);
					else readBits(16);
				}
				continue;
			}
			if (mode === 1) {
				flushBytes();
				var cntN = readBits(util.getLengthInBits(1, version));
				if (cntN < 0) return null;
				while (cntN >= 3) {
					var v3 = readBits(10); if (v3 < 0 || v3 >= 1000) return null;
					out += String(v3).padStart(3, '0'); cntN -= 3;
				}
				if (cntN === 2) {
					var v2 = readBits(7); if (v2 < 0 || v2 >= 100) return null;
					out += String(v2).padStart(2, '0');
				} else if (cntN === 1) {
					var v1 = readBits(4); if (v1 < 0 || v1 >= 10) return null;
					out += String(v1);
				}
			} else if (mode === 2) {
				flushBytes();
				var cntA = readBits(util.getLengthInBits(2, version));
				if (cntA < 0) return null;
				while (cntA >= 2) {
					var va = readBits(11); if (va < 0 || va >= 2025) return null;
					out += ALPHANUM[Math.floor(va / 45)] + ALPHANUM[va % 45];
					cntA -= 2;
				}
				if (cntA === 1) {
					var va1 = readBits(6); if (va1 < 0 || va1 >= 45) return null;
					out += ALPHANUM[va1];
				}
			} else if (mode === 4) {
				var cntB = readBits(util.getLengthInBits(4, version));
				if (cntB < 0) return null;
				for (var bi = 0; bi < cntB; bi++) {
					var bv = readBits(8); if (bv < 0) return null;
					rawBytes.push(bv);
				}
			} else if (mode === 8) {
				flushBytes();
				var cntK = readBits(util.getLengthInBits(8, version));
				if (cntK < 0) return null;
				var sjis = [];
				for (var ki = 0; ki < cntK; ki++) {
					var kv = readBits(13); if (kv < 0) return null;
					var assembled = ((Math.floor(kv / 0xC0)) << 8) | (kv % 0xC0);
					assembled += assembled < 0x1F00 ? 0x8140 : 0xC140;
					sjis.push((assembled >> 8) & 0xFF, assembled & 0xFF);
				}
				try { out += new TextDecoder('shift-jis').decode(new Uint8Array(sjis)); } catch (e) {}
			} else {
				return null;
			}
		}
		flushBytes();
		return out;
	}

	function decodeMatrix(mat) {
		var internal = global._QRInternal;
		if (!internal) return null;
		var util = internal.util, math = internal.math, RSBlock = internal.RSBlock;
		var dim = mat.length;
		var version = (dim - 17) / 4;
		if (version < 1 || version > 40 || version !== Math.floor(version)) return null;

		var fmt = readFormatInfo(mat, util);
		if (!fmt) return null;

		var rawCW = readCodewords(mat, version, fmt.mask, util);
		var rsBlocks = RSBlock.getRSBlocks(version, fmt.ecLevel);
		var totalCW = 0;
		for (var i = 0; i < rsBlocks.length; i++) totalCW += rsBlocks[i].totalCount;
		if (rawCW.length < totalCW) return null;

		// De-interleave
		var blocks = rsBlocks.map(function(b) { return new Array(b.totalCount); });
		var maxData = 0, maxEc = 0;
		for (var k = 0; k < rsBlocks.length; k++) {
			if (rsBlocks[k].dataCount > maxData) maxData = rsBlocks[k].dataCount;
			var ec = rsBlocks[k].totalCount - rsBlocks[k].dataCount;
			if (ec > maxEc) maxEc = ec;
		}
		var pos = 0;
		for (var di = 0; di < maxData; di++) {
			for (var bi = 0; bi < rsBlocks.length; bi++) {
				if (di < rsBlocks[bi].dataCount) blocks[bi][di] = rawCW[pos++];
			}
		}
		for (var ei = 0; ei < maxEc; ei++) {
			for (var bi2 = 0; bi2 < rsBlocks.length; bi2++) {
				var dc = rsBlocks[bi2].dataCount;
				if (dc + ei < rsBlocks[bi2].totalCount) blocks[bi2][dc + ei] = rawCW[pos++];
			}
		}

		// RS error correction
		var dataBytes = [];
		for (var j = 0; j < rsBlocks.length; j++) {
			var ecLen = rsBlocks[j].totalCount - rsBlocks[j].dataCount;
			if (!rsCorrect(blocks[j], ecLen, math)) return null;
			for (var dj = 0; dj < rsBlocks[j].dataCount; dj++) dataBytes.push(blocks[j][dj]);
		}

		return decodeBitStream(dataBytes, version, util);
	}

	function tryDecodeBinary(bin, w, h) {
		var finders = findFinderPatterns(bin, w, h);
		if (!finders) return null;
		var tl = finders.tl, tr = finders.tr, bl = finders.bl;
		var modSize = (tl.mod + tr.mod + bl.mod) / 3;
		var distTop = Math.hypot(tr.x - tl.x, tr.y - tl.y);
		var distLeft = Math.hypot(bl.x - tl.x, bl.y - tl.y);
		var estDim = Math.round(((distTop + distLeft) / 2) / modSize) + 7;
		var baseDim = Math.max(21, Math.min(177, Math.round((estDim - 17) / 4) * 4 + 17));
		var candidates = [baseDim];
		if (baseDim - 4 >= 21) candidates.push(baseDim - 4);
		if (baseDim + 4 <= 177) candidates.push(baseDim + 4);

		for (var ci = 0; ci < candidates.length; ci++) {
			var dim = candidates[ci];
			// 1. 尝试带 alignment pattern 的 4 点透视变换 (version >= 2)
			if (dim >= 25) {
				var ratio = (dim - 10) / (dim - 7);
				var estX = tl.x + (tr.x - tl.x) * ratio + (bl.x - tl.x) * ratio;
				var estY = tl.y + (tr.y - tl.y) * ratio + (bl.y - tl.y) * ratio;
				var align = findAlignmentPattern(bin, w, h, estX, estY, modSize);
				if (align) {
					var hMap = computeHomography(
						[[3.5, 3.5], [dim - 3.5, 3.5], [3.5, dim - 3.5], [dim - 6.5, dim - 6.5]],
						[[tl.x, tl.y], [tr.x, tr.y], [bl.x, bl.y], [align.x, align.y]]
					);
					if (hMap) {
						var resH = decodeMatrix(sampleGrid(bin, w, h, dim, hMap));
						if (resH !== null) return resH;
					}
				}
			}
			// 2. 尝试 3 点仿射变换 (对截屏与标准生成的二维码完全精确)
			var aMap = computeAffine(tl, tr, bl, dim);
			var resA = decodeMatrix(sampleGrid(bin, w, h, dim, aMap));
			if (resA !== null) return resA;
		}
		return null;
	}

	global.decodeQRImageData = function(imageData) {
		var w = imageData.width, h = imageData.height;
		if (w < 21 || h < 21) return null;
		var gray = toGrayscale(imageData);
		var thr = otsuThreshold(gray);

		// 依次尝试：Otsu 全局阈值 -> 局部自适应阈值 -> 反色全局阈值 -> 反色自适应阈值
		var passes = [
			function() { return binarizeGlobal(gray, w, h, thr, false); },
			function() { return binarizeAdaptive(gray, w, h, false); },
			function() { return binarizeGlobal(gray, w, h, thr, true); },
			function() { return binarizeAdaptive(gray, w, h, true); }
		];
		for (var i = 0; i < passes.length; i++) {
			var res = tryDecodeBinary(passes[i](), w, h);
			if (res !== null) return res;
		}
		return null;
	};
})(window);
