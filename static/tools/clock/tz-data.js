/* Global Countries & IANA Timezones Catalog (Chinese + English + Intl full fallback) */
(function(global) {
	'use strict';

	// 覆盖全球各主权国家与主要地区（[IANA时区, 中文城市名, 中文国家/地区]）
	var BASE_CITIES = [
		// 亚洲
		['Asia/Shanghai', '北京 / 上海', '中国'],
		['Asia/Hong_Kong', '香港', '中国香港'],
		['Asia/Macau', '澳门', '中国澳门'],
		['Asia/Taipei', '台北', '中国台湾'],
		['Asia/Urumqi', '乌鲁木齐', '中国'],
		['Asia/Tokyo', '东京', '日本'],
		['Asia/Seoul', '首尔', '韩国'],
		['Asia/Pyongyang', '平壤', '朝鲜'],
		['Asia/Ulaanbaatar', '乌兰巴托', '蒙古'],
		['Asia/Singapore', '新加坡', '新加坡'],
		['Asia/Kuala_Lumpur', '吉隆坡', '马来西亚'],
		['Asia/Bangkok', '曼谷', '泰国'],
		['Asia/Ho_Chi_Minh', '胡志明市 / 河内', '越南'],
		['Asia/Manila', '马尼拉', '菲律宾'],
		['Asia/Jakarta', '雅加达', '印度尼西亚'],
		['Asia/Makassar', '巴厘岛 / 望加锡', '印度尼西亚'],
		['Asia/Brunei', '斯里巴加湾市', '文莱'],
		['Asia/Phnom_Penh', '金边', '柬埔寨'],
		['Asia/Vientiane', '万象', '老挝'],
		['Asia/Yangon', '仰光', '缅甸'],
		['Asia/Dili', '帝力', '东帝汶'],
		['Asia/Kolkata', '新德里 / 孟买', '印度'],
		['Asia/Karachi', '卡拉奇 / 伊斯兰堡', '巴基斯坦'],
		['Asia/Dhaka', '达卡', '孟加拉国'],
		['Asia/Colombo', '科伦坡', '斯里兰卡'],
		['Asia/Kathmandu', '加德满都', '尼泊尔'],
		['Asia/Thimphu', '廷布', '不丹'],
		['Indian/Maldives', '马累', '马尔代夫'],
		['Asia/Kabul', '喀布尔', '阿富汗'],
		['Asia/Almaty', '阿拉木图', '哈萨克斯坦'],
		['Asia/Tashkent', '塔什干', '乌兹别克斯坦'],
		['Asia/Bishkek', '比什凯克', '吉尔吉斯斯坦'],
		['Asia/Dushanbe', '杜尚别', '塔吉克斯坦'],
		['Asia/Ashgabat', '阿什哈巴德', '土库曼斯坦'],
		['Asia/Dubai', '迪拜 / 阿布扎比', '阿联酋'],
		['Asia/Riyadh', '利雅得', '沙特阿拉伯'],
		['Asia/Qatar', '多哈', '卡塔尔'],
		['Asia/Kuwait', '科威特城', '科威特'],
		['Asia/Bahrain', '麦纳麦', '巴林'],
		['Asia/Muscat', '马斯喀特', '阿曼'],
		['Asia/Aden', '萨那 / 亚丁', '也门'],
		['Asia/Tehran', '德黑兰', '伊朗'],
		['Asia/Baghdad', '巴格达', '伊拉克'],
		['Asia/Damascus', '大马士革', '叙利亚'],
		['Asia/Beirut', '贝鲁特', '黎巴嫩'],
		['Asia/Amman', '安曼', '约旦'],
		['Asia/Jerusalem', '耶路撒冷 / 特拉维夫', '以色列'],
		['Asia/Gaza', '加沙 / 拉姆安拉', '巴勒斯坦'],
		['Asia/Nicosia', '尼科西亚', '塞浦路斯'],
		['Asia/Baku', '巴库', '阿塞拜疆'],
		['Asia/Yerevan', '埃里温', '亚美尼亚'],
		['Asia/Tbilisi', '第比利斯', '格鲁吉亚'],

		// 欧洲
		['Europe/London', '伦敦', '英国'],
		['Europe/Dublin', '都柏林', '爱尔兰'],
		['Europe/Paris', '巴黎', '法国'],
		['Europe/Berlin', '柏林 / 法兰克福', '德国'],
		['Europe/Amsterdam', '阿姆斯特丹', '荷兰'],
		['Europe/Brussels', '布鲁塞尔', '比利时'],
		['Europe/Luxembourg', '卢森堡', '卢森堡'],
		['Europe/Zurich', '苏黎世 / 日内瓦', '瑞士'],
		['Europe/Vienna', '维也纳', '奥地利'],
		['Europe/Rome', '罗马 / 米兰', '意大利'],
		['Europe/Vatican', '梵蒂冈', '梵蒂冈'],
		['Europe/San_Marino', '圣马力诺', '圣马力诺'],
		['Europe/Monaco', '摩纳哥', '摩纳哥'],
		['Europe/Vaduz', '瓦杜兹', '列支敦士登'],
		['Europe/Madrid', '马德里 / 巴塞罗那', '西班牙'],
		['Europe/Andorra', '安道尔城', '安道尔'],
		['Europe/Lisbon', '里斯本', '葡萄牙'],
		['Europe/Stockholm', '斯德哥尔摩', '瑞典'],
		['Europe/Oslo', '奥斯陆', '挪威'],
		['Europe/Copenhagen', '哥本哈根', '丹麦'],
		['Europe/Helsinki', '赫尔辛基', '芬兰'],
		['Atlantic/Reykjavik', '雷克雅未克', '冰岛'],
		['Europe/Warsaw', '华沙', '波兰'],
		['Europe/Prague', '布拉格', '捷克'],
		['Europe/Bratislava', '布拉迪斯拉发', '斯洛伐克'],
		['Europe/Budapest', '布达佩斯', '匈牙利'],
		['Europe/Bucharest', '布加勒斯特', '罗马尼亚'],
		['Europe/Sofia', '索非亚', '保加利亚'],
		['Europe/Athens', '雅典', '希腊'],
		['Europe/Istanbul', '伊斯坦布尔 / 安卡拉', '土耳其'],
		['Europe/Moscow', '莫斯科', '俄罗斯'],
		['Asia/Yekaterinburg', '叶卡捷琳堡', '俄罗斯'],
		['Asia/Novosibirsk', '新西伯利亚', '俄罗斯'],
		['Asia/Vladivostok', '符拉迪沃斯托克', '俄罗斯'],
		['Europe/Kyiv', '基辅', '乌克兰'],
		['Europe/Minsk', '明斯克', '白俄罗斯'],
		['Europe/Chisinau', '基希讷乌', '摩尔多瓦'],
		['Europe/Tallinn', '塔林', '爱沙尼亚'],
		['Europe/Riga', '里加', '拉脱维亚'],
		['Europe/Vilnius', '维尔纽斯', '立陶宛'],
		['Europe/Belgrade', '贝尔格莱德', '塞尔维亚'],
		['Europe/Zagreb', '萨格勒布', '克罗地亚'],
		['Europe/Ljubljana', '卢布尔雅那', '斯洛文尼亚'],
		['Europe/Sarajevo', '萨拉热窝', '波黑'],
		['Europe/Podgorica', '波德戈里察', '黑山'],
		['Europe/Skopje', '斯科普里', '北马其顿'],
		['Europe/Tirane', '地拉那', '阿尔巴尼亚'],
		['Europe/Malta', '瓦莱塔', '马耳他'],

		// 北美洲与加勒比
		['America/New_York', '纽约 / 华盛顿', '美国'],
		['America/Chicago', '芝加哥 / 达拉斯', '美国'],
		['America/Denver', '丹佛 / 盐湖城', '美国'],
		['America/Phoenix', '菲尼克斯', '美国'],
		['America/Los_Angeles', '洛杉矶 / 旧金山 / 西雅图', '美国'],
		['America/Anchorage', '安克雷奇', '美国'],
		['Pacific/Honolulu', '檀香山 (夏威夷)', '美国'],
		['America/Toronto', '多伦多 / 蒙特利尔', '加拿大'],
		['America/Vancouver', '温哥华', '加拿大'],
		['America/Edmonton', '卡尔加里 / 埃德蒙顿', '加拿大'],
		['America/Halifax', '哈利法克斯', '加拿大'],
		['America/St_Johns', '圣约翰斯', '加拿大'],
		['America/Mexico_City', '墨西哥城', '墨西哥'],
		['America/Cancun', '坎昆', '墨西哥'],
		['America/Havana', '哈瓦那', '古巴'],
		['America/Jamaica', '金斯敦', '牙买加'],
		['America/Nassau', '拿骚', '巴哈马'],
		['America/Santo_Domingo', '圣多明各', '多米尼加'],
		['America/Port-au-Prince', '太子港', '海地'],
		['America/Puerto_Rico', '圣胡安', '波多黎各'],
		['America/Port_of_Spain', '西班牙港', '特立尼达和多巴哥'],
		['America/Barbados', '布里奇敦', '巴巴多斯'],
		['America/Guatemala', '危地马拉城', '危地马拉'],
		['America/Belize', '贝尔莫潘', '伯利兹'],
		['America/El_Salvador', '圣萨尔瓦多', '萨尔瓦多'],
		['America/Tegucigalpa', '特古西加尔巴', '洪都拉斯'],
		['America/Managua', '马那瓜', '尼加拉瓜'],
		['America/Costa_Rica', '圣何塞', '哥斯达黎加'],
		['America/Panama', '巴拿马城', '巴拿马'],
		['America/Nuuk', '努克', '格陵兰'],

		// 南美洲
		['America/Sao_Paulo', '圣保罗 / 里约热内卢', '巴西'],
		['America/Manaus', '马瑙斯', '巴西'],
		['America/Argentina/Buenos_Aires', '布宜诺斯艾利斯', '阿根廷'],
		['America/Santiago', '圣地亚哥', '智利'],
		['America/Bogota', '波哥大', '哥伦比亚'],
		['America/Lima', '利马', '秘鲁'],
		['America/Caracas', '加拉加斯', '委内瑞拉'],
		['America/Guayaquil', '基多 / 瓜亚基尔', '厄瓜多尔'],
		['America/La_Paz', '拉巴斯', '玻利维亚'],
		['America/Asuncion', '亚松森', '巴拉圭'],
		['America/Montevideo', '蒙得维的亚', '乌拉圭'],
		['America/Guyana', '乔治敦', '圭亚那'],
		['America/Paramaribo', '帕拉马里博', '苏里南'],

		// 大洋洲
		['Australia/Sydney', '悉尼 / 堪培拉', '澳大利亚'],
		['Australia/Melbourne', '墨尔本', '澳大利亚'],
		['Australia/Brisbane', '布里斯班', '澳大利亚'],
		['Australia/Adelaide', '阿德莱德', '澳大利亚'],
		['Australia/Perth', '珀斯', '澳大利亚'],
		['Australia/Darwin', '达尔文', '澳大利亚'],
		['Pacific/Auckland', '奥克兰 / 惠灵顿', '新西兰'],
		['Pacific/Fiji', '苏瓦', '斐济'],
		['Pacific/Port_Moresby', '莫尔兹比港', '巴布亚新几内亚'],
		['Pacific/Guam', '关岛', '关岛'],
		['Pacific/Apia', '阿皮亚', '萨摩亚'],
		['Pacific/Tongatapu', '努库阿洛法', '汤加'],
		['Pacific/Efate', '维拉港', '瓦努阿图'],
		['Pacific/Guadalcanal', '霍尼亚拉', '所罗门群岛'],
		['Pacific/Palau', '恩吉鲁穆德', '帕劳'],
		['Pacific/Tarawa', '塔拉瓦', '基里巴斯'],
		['Pacific/Nauru', '亚伦', '瑙鲁'],
		['Pacific/Funafuti', '富纳富提', '图瓦卢'],
		['Pacific/Majuro', '马朱罗', '马绍尔群岛'],
		['Pacific/Pohnpei', '帕利基尔', '密克罗尼西亚'],
		['Pacific/Tahiti', '帕皮提 (大溪地)', '法属波利尼西亚'],

		// 非洲
		['Africa/Cairo', '开罗', '埃及'],
		['Africa/Johannesburg', '约翰内斯堡 / 开普敦', '南非'],
		['Africa/Lagos', '拉各斯 / 阿布贾', '尼日利亚'],
		['Africa/Nairobi', '内罗毕', '肯尼亚'],
		['Africa/Addis_Ababa', '亚的斯亚贝巴', '埃塞俄比亚'],
		['Africa/Casablanca', '卡萨布兰卡 / 拉巴特', '摩洛哥'],
		['Africa/Algiers', '阿尔及尔', '阿尔及利亚'],
		['Africa/Tunis', '突尼斯', '突尼斯'],
		['Africa/Tripoli', '的黎波里', '利比亚'],
		['Africa/Khartoum', '喀土穆', '苏丹'],
		['Africa/Juba', '朱巴', '南苏丹'],
		['Africa/Accra', '阿克拉', '加纳'],
		['Africa/Abidjan', '阿比让', '科特迪瓦'],
		['Africa/Dakar', '达喀尔', '塞内加尔'],
		['Africa/Douala', '雅温得 / 杜阿拉', '喀麦隆'],
		['Africa/Kinshasa', '金沙萨', '刚果(金)'],
		['Africa/Brazzaville', '布拉柴维尔', '刚果(布)'],
		['Africa/Luanda', '罗安达', '安哥拉'],
		['Africa/Dar_es_Salaam', '达累斯萨拉姆', '坦桑尼亚'],
		['Africa/Kampala', '坎帕拉', '乌干达'],
		['Africa/Kigali', '基加利', '卢旺达'],
		['Africa/Bujumbura', '布琼布拉', '布隆迪'],
		['Africa/Mogadishu', '摩加迪沙', '索马里'],
		['Africa/Djibouti', '吉布提', '吉布提'],
		['Africa/Asmara', '阿斯马拉', '厄立特里亚'],
		['Africa/Harare', '哈拉雷', '津巴布韦'],
		['Africa/Lusaka', '卢萨卡', '赞比亚'],
		['Africa/Maputo', '马普托', '莫桑比克'],
		['Africa/Blantyre', '利隆圭', '马拉维'],
		['Africa/Gaborone', '哈博罗内', '博茨瓦纳'],
		['Africa/Windhoek', '温得和克', '纳米比亚'],
		['Africa/Maseru', '马塞卢', '莱索托'],
		['Africa/Mbabane', '姆巴巴内', '斯威士兰'],
		['Indian/Antananarivo', '塔那那利佛', '马达加斯加'],
		['Indian/Mauritius', '路易港', '毛里求斯'],
		['Indian/Mahe', '维多利亚', '塞舌尔'],
		['Indian/Comoro', '莫罗尼', '科摩罗'],
		['Atlantic/Cape_Verde', '普拉亚', '佛得角'],
		['Africa/Bamako', '巴马科', '马里'],
		['Africa/Niamey', '尼亚美', '尼日尔'],
		['Africa/Ndjamena', '恩贾梅纳', '乍得'],
		['Africa/Ouagadougou', '瓦加杜古', '布基纳法索'],
		['Africa/Conakry', '科纳克里', '几内亚'],
		['Africa/Freetown', '弗里敦', '塞拉利昂'],
		['Africa/Monrovia', '蒙罗维亚', '利比里亚'],
		['Africa/Lome', '洛美', '多哥'],
		['Africa/Porto-Novo', '波多诺伏', '贝宁'],
		['Africa/Libreville', '利伯维尔', '加蓬'],
		['Africa/Malabo', '马拉博', '赤道几内亚'],
		['Africa/Bangui', '班吉', '中非'],
		['Africa/Nouakchott', '努瓦克肖特', '毛里塔尼亚'],
		['Africa/Banjul', '班珠尔', '冈比亚'],
		['Africa/Bissau', '比绍', '几内亚比绍'],
		['Africa/Sao_Tome', '圣多美', '圣多美和普林西比'],

		// 国际标准
		['UTC', 'UTC 协调世界时', '国际标准']
	];

	var REGION_CN = {
		Asia: '亚洲', Europe: '欧洲', America: '美洲', Africa: '非洲',
		Australia: '大洋洲', Pacific: '太平洋', Atlantic: '大西洋',
		Indian: '印度洋', Antarctica: '南极洲', Arctic: '北极'
	};

	function buildCatalog() {
		var seen = Object.create(null);
		var list = [];

		function isValidTz(tz) {
			try { new Intl.DateTimeFormat('en-US', { timeZone: tz }); return true; }
			catch (e) { return false; }
		}

		for (var i = 0; i < BASE_CITIES.length; i++) {
			var b = BASE_CITIES[i];
			if (seen[b[0]] || !isValidTz(b[0])) continue;
			seen[b[0]] = true;
			list.push({ id: b[0], name: b[1], region: b[2] });
		}

		// 自动补全浏览器 Intl 支持的全部全球 IANA 时区，确保无一遗漏
		if (typeof Intl !== 'undefined' && typeof Intl.supportedValuesOf === 'function') {
			try {
				var allTz = Intl.supportedValuesOf('timeZone');
				for (var j = 0; j < allTz.length; j++) {
					var tz = allTz[j];
					if (seen[tz]) continue;
					seen[tz] = true;
					var parts = tz.split('/');
					var cont = REGION_CN[parts[0]] || parts[0];
					var city = parts.slice(1).join(' / ').replace(/_/g, ' ') || tz;
					list.push({ id: tz, name: city, region: cont });
				}
			} catch (e) {}
		}

		return list;
	}

	global.WORLD_TZ_CATALOG = buildCatalog();
})(window);
