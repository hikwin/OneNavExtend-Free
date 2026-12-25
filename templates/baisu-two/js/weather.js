/**
 * 右上角天气卡片
 * 定位: BigDataCloud 免费客户端接口(无需Key, 根据访问者IP定位, 支持中文地名), 失败时回退 ipapi.co
 * 天气: Open-Meteo 免费接口(无需Key)
 * 结果缓存在 localStorage 中 30 分钟, 避免频繁请求
 */
(function () {
	var box = document.getElementById('he-plugin-standard');
	if (!box) { return; }

	var CACHE_KEY = 'baisu_two_weather';
	var CACHE_TIME = 30 * 60 * 1000; //缓存30分钟

	//WMO 天气代码 => [中文描述, 白天图标, 夜间图标]
	var WMO = {
		0: ['晴', '☀️', '🌙'],
		1: ['大部晴朗', '🌤️', '🌙'],
		2: ['多云', '⛅', '☁️'],
		3: ['阴', '☁️', '☁️'],
		45: ['雾', '🌫️', '🌫️'],
		48: ['冻雾', '🌫️', '🌫️'],
		51: ['小毛毛雨', '🌦️', '🌧️'],
		53: ['毛毛雨', '🌦️', '🌧️'],
		55: ['大毛毛雨', '🌧️', '🌧️'],
		56: ['冻毛毛雨', '🌧️', '🌧️'],
		57: ['强冻毛毛雨', '🌧️', '🌧️'],
		61: ['小雨', '🌦️', '🌧️'],
		63: ['中雨', '🌧️', '🌧️'],
		65: ['大雨', '🌧️', '🌧️'],
		66: ['冻雨', '🌧️', '🌧️'],
		67: ['强冻雨', '🌧️', '🌧️'],
		71: ['小雪', '🌨️', '🌨️'],
		73: ['中雪', '🌨️', '🌨️'],
		75: ['大雪', '❄️', '❄️'],
		77: ['雪粒', '🌨️', '🌨️'],
		80: ['小阵雨', '🌦️', '🌧️'],
		81: ['阵雨', '🌧️', '🌧️'],
		82: ['强阵雨', '⛈️', '⛈️'],
		85: ['小阵雪', '🌨️', '🌨️'],
		86: ['大阵雪', '❄️', '❄️'],
		95: ['雷阵雨', '⛈️', '⛈️'],
		96: ['雷阵雨伴冰雹', '⛈️', '⛈️'],
		99: ['强雷阵雨伴冰雹', '⛈️', '⛈️']
	};

	function getJSON(url) {
		return fetch(url, { cache: 'no-store' }).then(function (r) {
			if (!r.ok) { throw new Error('HTTP ' + r.status); }
			return r.json();
		});
	}

	//根据IP获取位置
	function getLocation() {
		return getJSON('https://api.bigdatacloud.net/data/reverse-geocode-client?localityLanguage=zh')
			.then(function (d) {
				if (d.latitude === undefined || d.longitude === undefined) { throw new Error('no location'); }
				return {
					lat: d.latitude,
					lon: d.longitude,
					city: d.city || d.locality || d.principalSubdivision || d.countryName || '未知地区'
				};
			})
			.catch(function () {
				return getJSON('https://ipapi.co/json/').then(function (d) {
					return { lat: d.latitude, lon: d.longitude, city: d.city || d.region || '未知地区' };
				});
			});
	}

	//获取天气
	function getWeather(loc) {
		var url = 'https://api.open-meteo.com/v1/forecast?latitude=' + loc.lat + '&longitude=' + loc.lon +
			'&current=temperature_2m,relative_humidity_2m,apparent_temperature,is_day,weather_code,wind_speed_10m' +
			'&daily=temperature_2m_max,temperature_2m_min&timezone=auto&forecast_days=1';
		return getJSON(url).then(function (d) {
			return {
				city: loc.city,
				temp: Math.round(d.current.temperature_2m),
				feel: Math.round(d.current.apparent_temperature),
				humidity: d.current.relative_humidity_2m,
				wind: Math.round(d.current.wind_speed_10m),
				code: d.current.weather_code,
				isDay: d.current.is_day,
				max: Math.round(d.daily.temperature_2m_max[0]),
				min: Math.round(d.daily.temperature_2m_min[0]),
				time: Date.now()
			};
		});
	}

	function render(w) {
		var info = WMO[w.code] || ['未知', '🌡️', '🌡️'];
		var icon = w.isDay ? info[1] : info[2];
		box.innerHTML =
			'<div class="wt-city" title="根据IP自动定位">📍 ' + w.city + '</div>' +
			'<div class="wt-now"><span class="wt-icon">' + icon + '</span><span class="wt-temp">' + w.temp + '<sup>°C</sup></span></div>' +
			'<div class="wt-desc">' + info[0] + '&nbsp;&nbsp;' + w.min + '° / ' + w.max + '°</div>' +
			'<div class="wt-more"><span>体感 ' + w.feel + '°</span><span>湿度 ' + w.humidity + '%</span><span>风速 ' + w.wind + 'km/h</span></div>';
		box.title = '点击刷新天气';
	}

	function renderMsg(msg) {
		box.innerHTML = '<div class="wt-msg">' + msg + '</div>';
	}

	function load(force) {
		if (!force) {
			try {
				var cache = JSON.parse(localStorage.getItem(CACHE_KEY));
				if (cache && Date.now() - cache.time < CACHE_TIME) { render(cache); return; }
			} catch (e) {}
		}
		renderMsg('天气加载中...');
		getLocation().then(getWeather).then(function (w) {
			try { localStorage.setItem(CACHE_KEY, JSON.stringify(w)); } catch (e) {}
			render(w);
		}).catch(function () {
			renderMsg('天气获取失败<br><small>点击重试</small>');
		});
	}

	box.addEventListener('click', function () { load(true); });
	load(false);
})();
