{{--
    Estilos de マイコレ (UI moderna, paso 1, S4). Antes: el <style> del <head> del legacy (sample_*, templateThum,
    selectFamily: sin uso en estas pantallas, se quitan) y los <style> de cada sección, que se pisaban entre sí.
    Ahora un solo bloque con los tokens --crm-*; se conservan las clases que lee el JS (scripts/*):
    .imageDisplay, .imageFrame(.loading), .bannerDisplay, .bannerFrame(.loading), .bannerStatusList, .bannerCell1/2,
    .jqis* (imageselect.js), .areaCheckWrap, .areaShopLabel, .areaNonShopLabel, .url_param, .del_pic_wrap.
--}}
@if ($applicationUseFlg)
<style type="text/css">
.imageList,
.bannerList {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
	gap: 12px;
}
.imageDisplay,
.bannerDisplay {
	display: flex;
	flex-direction: column;
	gap: 8px;
	min-width: 0;
	padding: 10px;
	border: 1px solid var(--crm-line);
	border-radius: var(--crm-radius-card);
	background: var(--crm-surface);
	vertical-align: top;
}
.imageDisplay input[type='file'],
.bannerDisplay input[type='file'] {
	width: 100%;
	height: auto;
	padding: 6px;
	font-size: 12px;
}
.imageFrame,
.bannerFrame {
	position: relative;
	min-height: 140px;
	padding: 5px;
	border-radius: var(--crm-radius-ctl);
	background-color: var(--crm-surface-2);
	overflow: hidden;
}
.bannerFrame {
	min-height: 59px;
}
.imageFrame img,
.bannerFrame img {
	display: block;
	border-radius: 4px;
}
.bannerFrame.loading:after,
.imageFrame.loading:after {
	content: " ";
	display: block;
	position: absolute;
	inset: 0;
	width: 36px;
	height: 36px;
	margin: auto;
	border: 3px solid var(--crm-line);
	border-top-color: var(--crm-accent);
	border-radius: 999px;
	animation: cnt-spin 0.8s linear infinite;
}
.url_param input {
	width: 100% !important;
}
.del_pic_wrap {
	text-align: right;
}

/* バナー: 自由選択 / ﾃﾞﾌｫﾙﾄ選択 */
.bannerStatusList {
	display: flex;
	flex-wrap: wrap;
	gap: 4px 12px;
	margin: 0;
	padding: 0;
	list-style: none;
}
.bannerStatusList li,
.bannerStatusList li label,
.bannerStatusList li input {
	cursor: pointer;
}
.bannerCell1,
.bannerCell2 {
	min-height: 90px;
}
.bannerCell2 {
	display: none;
}
.jqis_header img {
	width: 100% !important;
	height: auto !important;
}
.jqis_header {
	width: 100% !important;
	height: auto !important;
	text-align: center;
	border: 5px solid var(--crm-surface-2) !important;
	background-color: var(--crm-surface-2) !important;
	border-radius: var(--crm-radius-ctl);
}
.jqis {
	width: 100% !important;
	height: auto !important;
	margin-bottom: 26px;
}
.jqis_dropdown {
	position: relative;
	width: 200px !important;
	height: 300px !important;
	min-height: 300px !important;
	overflow-y: scroll;
	background: var(--crm-surface);
	border: 1px solid var(--crm-line);
	border-radius: var(--crm-radius-ctl);
	box-shadow: var(--crm-shadow-md);
}
.jqis_dropdown img {
	margin-bottom: 5px;
}

/* 表示店舗 (全店舗 + árbol de áreas) */
.cnt-shopbox {
	padding: 6px 8px;
	border: 1px solid var(--crm-line);
	border-radius: var(--crm-radius-ctl);
	font-size: 12px;
}
.cnt-shopbox__title {
	display: flex;
	align-items: center;
	gap: 6px;
	margin-bottom: 4px;
	color: var(--crm-muted);
	font-size: 11px;
	font-weight: 700;
}
@if (in_array($section, ['cover', 'banner'], true) && count($shops))
.areaCheckWrap {
	margin-bottom: 2px;
	margin-left: 4px;
}
.areaCheckWrap .areaCheckWrap {
	margin-left: 0;
	padding-left: 10px;
}
.areaCheckWrap .areaShopLabel {
	margin-left: 16px !important;
}
.areaBtn {
	color: var(--crm-accent-soft-fg);
	cursor: pointer;
	font-weight: 600;
}
@endif

/* HOME メインイメージ / サムネイル: 全店舗用 | 各店舗 */
.cnt-homegrid {
	display: grid;
	grid-template-columns: minmax(210px, 240px) minmax(0, 1fr);
	gap: 16px;
}
.cnt-homegrid__title {
	margin: 0 0 8px;
	color: var(--crm-muted);
	font-size: 12px;
	font-weight: 700;
}
@media (max-width: 640px) {
	.cnt-homegrid {
		grid-template-columns: minmax(0, 1fr);
	}
}

/* HOME コメント: 全店舗設定 | 店舗別設定 */
.cnt-comments {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
	gap: 12px;
}
</style>
@endif
