<?

// config('global_var.xxx')
// config('global_var.db_postgre')

return [
	'db_postgre' => ['01','03','04','05','06','15','16','17','18','1A','1B','1C','1D','1E','1F','1G','1H','1I','1J','1K','1L','1M','1N','1O','1P','1Q','1R','1S','1T','1U','1V','1W','1Y','1Z','20','21','22','25','26','27','28','2A','2B','2C','2D','2E','2F','2G','2H','2I','2J','2K','2L','2M','2N','2O','2P','2Q','2R','30','31','32','33','34','35','36','37','38','39','43','44','46','47','48','50','51','AA','AC'],
	
	'create_by' => 'API_PRO',
	'ket_klik' => 'PBIDM_KLIK',
	'ket_spi' => 'PBIDM_SPI',
	
	// TABLE TRANSACTION
	'pb_online' => 'pb_online',
	'pb_pending' => 'pb_pending',
	
	// TABLE TMI
	'tmi_status' => 'pb_status',
	'tmi_header' => 'pb_header',
	'tmi_detail' => 'pb_detail',
	'tmi_promo' => 'pb_promo',
	
	// LOG
	'log_pbigrapi' => 'logs_aldoapi',
	'log_refund' => 'log_jobgetrefund',
	
	// API
	'url_tele' => 'http://172.20.28.14:2150/telegram',
	'url_gurih' => 'https://gurih-mart.klikindogrosir.com/api/update_trx',
	'url_refund_klik' => 'http://172.31.27.22/refund/',
	'url_refund_spi' => 'http://172.31.66.39/refund/',
	'url_push_klik' => 'https://klikapi.mitraindogrosir.co.id/api/pushpbpertrx',
	'url_push_spi' => 'https://apispi.klikindogrosir.com/api/pushpbpertrx',
	
	// KEY
	'key_gurih' => 'CWQi+a87Y0bTwKWcsmnpy6KfM/MOsM/DksQ6Aun9xug=',
	'key_refund' => 'zEebxEx3Y44V8UdNJdkOE79HdYEMKDER1eEvYg2T',
];