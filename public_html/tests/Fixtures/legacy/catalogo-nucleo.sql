-- Catálogos del legacy para las pruebas (datos de crm2-php8/db/crm2019.backup, sin cambios): contenidos de permiso
-- (tb_kengen_contents) y módulos con sus opciones (tb_base_system, _child, _grandchild). Solo nombres de menú,
-- sin claves ni datos de clientes. Lo carga loadLegacyCatalog() (tests/Feature/Recorrido/helpers.php).
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (0, '基本情報管理', '1', 11, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (10, '', '', NULL, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (8, '女の子管理', '', 10, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (1, '顧客管理', '1', 1, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (2, '販売管理', '0', 2, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (3, '販売促進管理', '1', 3, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (4, 'ホームページ管理', '1', 5, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (5, '業務支援管理', '1', 6, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (6, 'マイページ管理', '1', 4, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (7, '端末管理', '1', 7, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (9, '予約管理', '1', 8, '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>', '<><><><><>');
INSERT INTO public.tb_base_system (cd, system_name, system_flg, narabi, sys_elements, sys_attributes, sys_keywords, sys_values, sys_types, sys_attribute_to) VALUES (11, '予約管理', '0', 9, '', '', '', '', '', '');
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (0, 0, '基本情報管理', '1', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (1, 0, '店舗管理', '0', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (10, 1, '顧客管理', '1', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (20, 2, '商品情報管理', '0', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (21, 2, '在庫管理', '0', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (22, 2, '仕入管理', '0', 3);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (23, 2, '販売商品管理', '0', 4);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (24, 2, '販売管理', '0', 5);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (30, 3, 'メルマガ管理', '1', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (31, 3, 'クーポン管理', '0', 5);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (32, 3, 'マイクーポン管理', '1', 6);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (33, 3, 'スタンプ管理', '1', 7);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (34, 3, 'アンケート管理', '1', 8);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (35, 3, 'DM管理', '0', 9);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (36, 3, '来店履歴管理', '1', 10);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (37, 3, '予約管理', '0', 11);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (38, 3, 'デコメール管理', '1', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (103, 3, 'フォローメール管理', '1', 3);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (104, 3, '自動メール管理', '1', 4);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (113, 3, 'プッシュ通知', '1', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (114, 3, 'ポイント管理', '1', 7);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (115, 3, 'スマトピ連携', '1', 5);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (40, 4, 'PCHP管理', '0', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (50, 5, 'スタッフ管理', '1', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (51, 5, '勤怠管理', '1', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (52, 5, '初期設定', '0', 3);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (112, 5, 'スケジュール管理', '0', 4);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (60, 6, 'マイページ管理', '1', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (61, 6, '携帯HP管理', '1', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (62, 6, '求人情報管理', '1', 3);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (107, 6, 'フォトギャラリー管理', '1', 4);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (108, 6, 'ガチャリン管理', '0', 5);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (70, 7, '電子看板管理', '0', 1);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (106, 7, '情報端末管理', '0', 2);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (110, 7, 'ペーパーサイネージ', '0', 3);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (111, 7, 'ビーコン管理', '0', 5);
INSERT INTO public.tb_base_system_child (cd, tb_base_system_cd, system_name, system_flg, rank) VALUES (105, 9, '予約管理', '1', 1);
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (4, 1, 10, NULL, '1', 'マイアルバム管理');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (7, 1, 10, NULL, '1', 'ポイント管理');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (10, 1, 10, NULL, '1', '顧客ランク（使用金額ランク）');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (11, 1, 10, NULL, '1', '顧客ランク（来店回数ランク）');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (16, 1, 10, NULL, '0', '購買履歴');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (17, 1, 10, NULL, '1', 'Aprint用CSV出力');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (1, 3, 32, NULL, '0', '印刷');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (18, 3, 32, NULL, '1', 'ポイント交換クーポン');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (12, 3, 33, NULL, '0', 'スタンプ会計処理');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (2, 5, 50, NULL, '0', 'ホームページ情報');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (5, 6, 60, NULL, '1', 'マイページデザイン管理');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (13, 6, 60, NULL, '0', 'QRコード使用');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (14, 6, 60, NULL, '0', 'マイアルバムアドレス');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (15, 6, 60, NULL, '0', 'マイフリーページ');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (3, 6, 61, NULL, '1', 'フリーページ管理');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (6, 6, 61, NULL, '1', '携帯HPデザイン管理');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (8, 9, 105, NULL, '0', 'リアルタイム印刷');
INSERT INTO public.tb_base_system_grandchild (cd, tb_base_system_cd, tb_base_system_child_cd, rank, system_flg, system_name) VALUES (9, 9, 105, NULL, '0', '予約一覧出力');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1023, '求人情報管理', 6, '求人情報管理の制御です
		■機能1
		求人情報の閲覧権限
		■機能2
		求人情報を新規登録
		■機能3
		求人情報の編集
		■機能4
		求人情報の削除', '1', '1303725710', '1303985652');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (16, 'マンション・ビル名(カナ)', 1, '', '', '1303724760', '1303724760');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1030, '機能設定', 9, '', '', '1303726299', '1303726299');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1031, '権限管理', 0, '', '', '1303726334', '1303726334');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1027, '予約項目管理', 9, '予約項目管理についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725805', '1303990800');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1020, '携帯HPヘッダ画像管理', 6, '携帯HPヘッダ画像管理についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725631', '1303979937');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1011, 'アンケート管理', 3, 'アンケート管理についての制御です。
		■機能1
		アンケートの発行手続き権限
		■機能2
		過去アンケート配信の閲覧権限
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725508', '1303966134');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (27, '個人メールアドレス', 1, '', '1', '1303724882', '1303724882');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (7, '名前(カナ)', 1, '', '', '1303724654', '1303724654');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (8, '名前', 1, '', '', '1303724667', '1303724667');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (9, '郵便番号', 1, '', '1', '1303724681', '1303724681');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (2, 'パスワード', 1, '', '1', '1303197914', '1303198495');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (11, '市区町村(カナ)', 1, '', '1', '1303724701', '1303724701');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (13, 'マンション・ビル名', 1, '', '1', '1303724725', '1303724725');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (21, 'メールアドレス2', 1, '', '1', '1303724817', '1303724817');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (14, '市区町村', 1, '', '1', '1303724738', '1303724738');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (15, '丁目・番地', 1, '', '1', '1303724747', '1303724747');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (17, 'マンション・ビル名', 1, '', '', '1303724774', '1303724774');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (18, '電話番号', 1, '', '1', '1303724783', '1303724783');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (20, 'メールアドレス1', 1, '', '1', '1303724806', '1303724806');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (22, '指名担当者', 1, '', '', '1303724828', '1303724828');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1019, '新着情報管理', 6, '新着情報管理についての制御です。
		■機能1
		閲覧権限
		■機能2
		新規書込み権限
		■機能3
		編集権限
		■機能4
		削除権限', '1', '1303725620', '1303984537');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (23, '生年月日', 1, '', '1', '1303724844', '1303724844');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (24, '性別', 1, '', '1', '1303724852', '1303724852');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (25, '血液型', 1, '', '1', '1303724861', '1303724861');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (46, '担当者 メールアドレス', 1, '', '', '1303725270', '1303725270');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (47, 'メールマガジン配信有無', 1, '', '', '1303725281', '1303725281');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (48, 'アドレス区分', 1, '', '', '1303725290', '1303725290');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (26, '携帯電話番号', 1, '', '1', '1303724869', '1303724869');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1, 'ID', 1, '', '1', '1303197381', '1303358898');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (50, '備考', 1, '', '', '1303725312', '1303725312');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1012, '来店履歴管理', 3, '来店履歴に関する制御です
		■機能1
		来店履歴の閲覧権限
		■機能2
		カードリーダー設定権限
		■機能3
		特に使用しません。
		■機能4
		特に使用しません。', '1', '1303725526', '1303985503');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1013, '予約管理', 3, '予約に関する機能制御
		■機能1
		新規予約の受付権限
		■機能2
		予約状況の閲覧権限
		■機能3
		予約情報の編集権限
		■機能4
		予約情報の削除権限
		予約カテゴリ登録・変更権限
		予約項目設定権限', '1', '1303725541', '1303975687');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (3, '会員番号', 1, '', '', '1303198469', '1303198469');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (4, '管理番号', 1, '', '', '1303724617', '1303724617');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (5, '登録店舗', 1, '', '', '1303724633', '1303724633');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (6, '個人・法人', 1, '', '', '1303724644', '1303724644');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (10, '都道府県', 1, '', '1', '1303724691', '1303724691');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (12, 'マンション・ビル名（カナ）', 1, '', '1', '1303724713', '1303724713');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (19, 'ファックス番号', 1, '', '1', '1303724795', '1303724795');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1028, 'スタッフ割当', 9, 'スタッフ割当についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303726200', '1303990965');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (28, '職業', 1, '', '1', '1303724891', '1303724891');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (29, '勤務先 名前(カナ)', 1, '', '1', '1303724902', '1303724902');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (30, '勤務先 名前', 1, '', '1', '1303724913', '1303724913');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (31, '勤務先 業種', 1, '', '1', '1303724923', '1303724923');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (32, '勤務先 電話番号', 1, '', '1', '1303724931', '1303724931');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (33, '勤務先 ファックス番号', 1, '', '1', '1303724942', '1303724942');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (34, '設立年月日', 1, '', '', '1303724951', '1303724951');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (35, '資本金', 1, '', '', '1303724973', '1303724973');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (36, '代表者 名前(カナ)', 1, '', '', '1303724986', '1303724986');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (37, '代表者 名前', 1, '', '', '1303725043', '1303725043');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (38, '代表者 生年月日', 1, '', '', '1303725057', '1303725057');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (39, '代表者 性別', 1, '', '', '1303725066', '1303725066');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (40, '業種', 1, '', '', '1303725076', '1303725076');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (41, '部署', 1, '', '', '1303725090', '1303725090');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (42, '担当者 名前(カナ)', 1, '', '', '1303725102', '1303725102');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (43, '担当者 名前', 1, '', '', '1303725231', '1303725231');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (44, '担当者 電話番号', 1, '', '', '1303725249', '1303725249');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (45, '担当者 ファックス番号', 1, '', '', '1303725261', '1303725261');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (49, '顧客グループ', 1, '', '', '1303725302', '1303725302');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1004, 'フォトアルバム', 1, '【作業未】', '', '1303725410', '1303985453');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1025, 'インフォーメーション管理', 5, '', '', '1303725759', '1303725759');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1014, 'マイページデザイン管理', 6, 'マイページデザイン管理についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725556', '1303976107');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1017, 'マイページヘッダ画像管理', 6, 'マイページヘッダ画像管理についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725589', '1303979771');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1018, '携帯HPデザイン管理', 6, '携帯HPデザイン管理についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725601', '1303979863');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1002, 'csv出力', 1, '顧客CSVの出力の制御です。
		■機能1
		CSV出力が行える
		■機能2
		使用しません
		■機能3
		使用しません
		■機能4
		使用しません', '1', '1303198541', '1303872267');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1003, '顧客グループ情報', 1, '【作業未】
		■機能1
		設定情報の閲覧が行える
		■機能2
		設定情報登録が行える
		■機能3
		設定情報編集が行える
		■機能4
		設定情報削除が行える', '', '1303725393', '1303985440');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1005, 'メルマガ管理', 3, '■機能1
		過去メール・予定メール一覧の閲覧が行える（クーポン管理分も含みます）
		■機能2
		メール配信が行える（クーポン管理分も含みます）
		■機能3
		予定済みメールの編集が行える
		■機能4
		過去履歴の削除が行える（クーポン管理分も含みます）', '1', '1303725428', '1303962375');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1006, 'デコメール管理', 3, '■機能1
		過去メール・予定メール一覧の閲覧が行える
		■機能2
		メール配信が行える
		■機能3
		予定済みメールの編集が行える
		■機能4
		過去履歴の削除が行える ', '1', '1303725439', '1303918929');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1021, '店舗詳細管理', 6, '店舗詳細管理についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303725649', '1303980037');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1022, 'メニュー管理', 6, 'メニュー管理についての制御です。
		■機能1
		閲覧権限
		■機能2
		新規書込み権限
		■機能3
		編集権限
		■機能4
		削除権限', '1', '1303725694', '1303984507');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1009, 'クーポン管理', 3, 'クーポン管理の制御です。
		■機能1
		クーポン一覧の閲覧が行えます。
		■機能2
		クーポンの登録が行えます。
		■機能3
		既存クーポンの編集・表示フラグの変更が行えます。
		■機能4
		クーポンの削除が行えます。', '1', '1303725474', '1303959072');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1024, 'スタッフ管理', 5, 'スタッフ管理の挙動についての制御です。
		■機能1
		スタッフ情報の詳細画面を閲覧する事ができる。
		■機能2
		スタッフ情報の新規登録を行う事ができる。
		■機能3
		スタッフ情報の編集を行う事ができる。
		■機能4
		スタッフ情報の削除を行う事ができる。', '1', '1303725747', '1303947328');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1026, '予約システム', 9, '', '', '1303725778', '1303975734');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1010, 'スタンプ管理', 3, 'スタンプに関しての制御です。
		■機能1
		スタンプデザイン管理の制御
		■機能2
		スタンプ仕様管理の制御
		■機能3
		スタンプルールについての制御
		■機能4
		クーポンお知らせ機能の制御', '1', '1303725497', '1303962767');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1029, '予約設定', 9, '予約設定についての制御です。
		■機能1
		設定を行う事ができる権限
		■機能2
		現在は使用しません
		■機能3
		現在は使用しません
		■機能4
		現在は使用しません', '1', '1303726282', '1303991029');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1007, 'フォローメール管理', 3, '■機能1
		設定一覧の閲覧が行える
		■機能2
		新規設定が行える
		■機能3
		設定済内容の編集が行える
		■機能4
		設定の停止・解除が行える ', '1', '1303725450', '1304333631');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1008, '自動メール管理', 3, '■機能1
		設定一覧の閲覧が行える
		■機能2
		新規設定が行える
		■機能3
		設定済内容の編集が行える
		■機能4
		設定の停止・解除が行える ', '1', '1303725459', '1304333653');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1001, '会員登録', 1, '会員情報操作に関しての制御です。
		■機能1
		顧客詳細を閲覧が行える
		■機能2
		顧客新規登録が行える
		■機能3
		顧客情報編集が行える
		■機能4
		顧客情報削除が行える', '1', '1303198427', '1303872136');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1015, 'トピックス管理', 6, 'トピックス管理についての制御です。
		■機能1
		閲覧権限
		■機能2
		新規書込み権限
		■機能3
		編集権限
		■機能4
		削除権限', '1', '1303725566', '1303976305');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1016, 'オススメ管理', 6, 'オススメ管理についての制御です。
		■機能1
		閲覧権限
		■機能2
		新規書込み権限
		■機能3
		編集権限
		■機能4
		削除権限', '1', '1303725577', '1303978792');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1032, 'マイフリーページ管理', 6, '
マイフリーページ管理についての制御です。
■機能1
閲覧権限
■機能2
新規書込み権限
■機能3
編集権限
■機能4
削除権限', '1', '1600423960', '1600423960');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1033, '売上管理', 1, '
■機能1　売上データの閲覧ができる
■機能2　売上データの新規登録ができる（経費含め）
■機能3　売上データの編集ができる
■機能4　売上データの削除ができる', '1', '1600423960', '1600423960');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1034, 'SNS管理', 12, '
SNS管理についての制御です。
■機能1
設定を行う事ができる権限
■機能2
現在は使用しません
■機能3
現在は使用しません
■機能4
現在は使用しません', '1', '1600423960', '1600423960');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1035, 'マイコレ管理', 6, '
マイコレ管理の制御です
■機能1
設定を行う事ができる権限
■機能2
現在は使用しません
■機能3
現在は使用しません
■機能4
現在は使用しません', '1', '1600423960', '1600423960');
INSERT INTO public.tb_kengen_contents (cd, name, tb_base_system_cd, comment, hyouji_flg, touroku_date, update_date) VALUES (1036, 'フォトギャラリー管理', 6, '
フォトギャラリー管理の制御です
■機能1
設定を行う事ができる権限
■機能2
現在は使用しません
■機能3
現在は使用しません
■機能4
現在は使用しません
', '1', '1600423960', '1600423960');
