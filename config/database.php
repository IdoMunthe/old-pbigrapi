<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PDO Fetch Style
    |--------------------------------------------------------------------------
    |
    | By default, database results will be returned as instances of the PHP
    | stdClass object; however, you may desire to retrieve records in an
    | array format for simplicity. Here you can tweak the fetch style.
    |
    */

    'fetch' => PDO::FETCH_CLASS,

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
    */

    'default' => env('DB_CONNECTION', 'api_igr'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
    */

    'connections' => [
        'api_igr' => [
            'driver'    => 'mysql',
            'host'      => 'prod-00-pbigrmysql.c5migqumsf5j.ap-southeast-3.rds.amazonaws.com',
            'database'  => 'tempAldo',
            'username'  => 'aldoapi',
            'password'  => 'apipunyaAldo',
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ],

        'igrcrm' => [
            'driver' => 'oracle',
            'host' => '192.168.10.42',
            'port' => '1521',
            'database' => 'IGRCRM',
            'username' => 'IGRCRM',
            'password' => 'IGRCRM',
            'charset' => 'AL32UTF8',
            'prefix' => '',
        ],
		
		'igrmktho' => [
            'driver' => 'oracle',
            'host' => '172.20.28.24',
            'port' => '1521',
            'database' => 'igrmktho',
            'username' => 'igrmktho',
            'password' => 'igrmktho',
            'charset' => 'AL32UTF8',
            'prefix' => '',
        ],

        /*
         * ------------------------------------
         * ----- KONEKSI KE KlikIGR MySQL -----
         * ------------------------------------
         */
        'klikigr' => [
            'driver'    => 'mysql',
            'host'      => 'dbklikigr.cx3kaycxxgg1.ap-southeast-1.rds.amazonaws.com',
            'database'  => 'dbklikigr',
            'username'  => 'dbklikigr',
            'password'  => 'dbklikigr123',
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ],

        'klikaws' => [
            'driver'    => 'mysql',
            'host'      => 'dbklikigr.cx3kaycxxgg1.ap-southeast-1.rds.amazonaws.com',
            'database'  => 'dbklikigr',
            'username'  => 'dbklikigr',
            'password'  => 'dbklikigr123',
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ],

        'klikcbn' => [
            'driver'    => 'mysql',
            'host'      => '172.31.2.187',
            'database'  => 'dbklikigr',
            'username'  => 'dbklik',
            'password'  => 'dbklik123',
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ],

        'tmi' => [
            'driver'    => 'mysql',
            'host'      => env('DB_HOST', '172.31.2.187'),
            'database'  => env('DB_DATABASE', 'dbkasir'),
            'username'  => env('DB_USERNAME', 'tmikasir'),
            'password'  => env('DB_PASSWORD', 'Mesah1212'),
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ],
		
		'spi' => [
	        'host'      => 'dbklikigr.cfh0kreafnin.ap-southeast-3.rds.amazonaws.com',         
	        'database'  => 'dbklikigr',
	        'username'  => 'klikspi',
	        'password'  => 'kliksp1!',      
            'driver'    => 'mysql',
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
        ],

        /*
         * ------------------------------------
         * ------ KONEKSI KE IGR ORACLE -------
         * ------------------------------------
         */
        // 01 = Cipinang
        'igrcpg' => [
            'driver' => 'pgsql',
            'host' => '192.168.226.191',
            'port' => '5432',
            'database' => 'igrcpg',
            'username' => 'igrcpg',
            'password' => 'M1ghtyth0rcpg!',
            'charset' => 'utf8',
            'schema' => 'igrcpg',
			'prefix' => '',
        ],
        // 02 = Bandengan --> NON-AKTIF

        // 03 = Surabaya
        'igrsby' => [
            'driver' => 'pgsql',
            'host' => '192.168.227.191',
            'port' => '5432',
            'database' => 'igrsby',
            'username' => 'igrsby',
            'password' => 'V1s10nsby!',
            'charset' => 'utf8',
            'schema' => 'igrsby',
			'prefix' => '',
        ],
        // 04 = Bandung
        'igrbdg' => [
            'driver' => 'pgsql',
            'host' => '192.168.222.191',      
            'port' => '5432',
            'database' => 'igrbdg',
            'username' => 'igrbdg',
            'password' => 'Ind0gros1r2018', // Ind0gros1r2018
            'charset' => 'utf8',
			'schema' => 'igrbdg',
            'prefix' => '',
        ],
        // 05 = Tangerang
		'igrtgr' => [
            'driver' => 'pgsql',
            'host' => '192.168.228.191',
            'port' => '5432',
            'database' => 'igrtgr',
            'username' => 'igrtgr',
            'password' => 'Gr34thulktgr!',
            'charset' => 'utf8',
            'schema' => 'igrtgr',
			'prefix' => '',
        ],
        // 06 = Yogyakarta
        'igrygy' => [
            'driver' => 'pgsql',
            'host' => '192.168.224.191',
            'port' => '5432',
            'database' => 'igrygy',
            'username' => 'igrygy',
            'password' => 'Sp1d3rmanyog!',
            'charset' => 'utf8',
            'schema' => 'igrygy',
			'prefix' => '',
        ],
        // 15 = Medan
        'igrmdn' => [
            'driver' => 'pgsql',
            'host' => '192.168.229.191',
            'port' => '5432',
            'database' => 'igrmdn',
            'username' => 'igrmdn',
            'password' => 'Sc4rl3tw1cmdn!', // Sc4rl3tw1cmdn!
            'charset' => 'utf8',
			'schema' => 'igrmdn',
            'prefix' => '',
        ],
        // 16 = Bekasi
        'igrbks' => [
            'driver' => 'pgsql',
            'host' => '192.168.225.191',
            'port' => '5432',
            'database' => 'igrbks',
            'username' => 'igrbks',
            'password' => '1r0nm4nbks!',
            'charset' => 'utf8',
            'schema' => 'igrbks',
			'prefix' => '',
        ],
        // 17 = Palembang
        'igrplg' => [
            'driver' => 'pgsql',
            'host' => '192.168.232.191',
            'port' => '5432',
            'database' => 'igrplg',
            'username' => 'igrplg',
            'password' => 'V4lkyr13plg!', // V4lkyr13plg!
            'charset' => 'utf8',
			'schema' => 'igrplg',
            'prefix' => '',
        ],
        // 18 = Kemayoran
        'igrkmy' => [
            'driver' => 'pgsql',
            'host' => '192.168.234.191',
            'port' => '5432',
            'database' => 'igrkmy',
            'username' => 'igrkmy',
            'password' => 'C4ptus4kmy!',
            'charset' => 'utf8',
            'schema' => 'igrkmy',
			'prefix' => '',
        ],
        // 20 = Pekanbaru
        'igrpku' => [
            'driver' => 'pgsql',
            'host' => '192.168.235.191',
            'port' => '5432',
            'database' => 'igrpku',
            'username' => 'igrpku',
            'password' => 'Bl4ckw1dowpku!', // Bl4ckw1dowpku!
            'charset' => 'utf8',
			'schema' => 'igrpku',
            'prefix' => '',
        ],
        // 21 = Samarinda
        'igrsmd' => [
            'driver' => 'pgsql',
            'host' => '192.168.236.191',
            'port' => '5432',
            'database' => 'igrsmd',
            'username' => 'igrsmd',
            'password' => 'Furrysmd!',
            'charset' => 'utf8',
			'schema' => 'igrsmd',
            'prefix' => '',
        ],
        // 22 = Semarang
        'igrsmg' => [
            'driver' => 'pgsql',
            'host' => '192.168.237.191',
            'port' => '5432',
            'database' => 'igrsmg',
            'username' => 'igrsmg',
            'password' => 'H4wkey3smg!', // H4wkey3smg!
            'charset' => 'utf8',
            'schema' => 'igrsmg',
			'prefix' => '',
        ],
        // 25 = Bogor
        'igrbgr' => [
            'driver' => 'pgsql',
            'host' => '192.168.240.191',
            'port' => '5432',
            'database' => 'igrbgr',
            'username' => 'igrbgr',
            'password' => '4ntm4nbgr!',
            'charset' => 'utf8',
            'schema' => 'igrbgr',
			'prefix' => '',
        ],
        // 26 = Pontianak
        'igrptk' => [
			'driver' => 'pgsql',
            'host' => '192.168.238.191',
            'port' => '5432',
            'database' => 'igrptk',
            'username' => 'igrptk',
            'password' => 'Bp4nthptk!',
            'charset' => 'utf8',
            'schema' => 'igrptk',
			'prefix' => '',
        ],
        // 27 = Banjarmasin
        'igrbms' => [
            'driver' => 'pgsql',
            'host' => '192.168.239.191',
            'port' => '5432',
            'database' => 'igrbms',
            'username' => 'igrbms',
            'password' => 'Drstr4ng3bms!',
            'charset' => 'utf8',
            'schema' => 'igrbms',
			'prefix' => '',
        ],
        // 28 = Manado
        'igrmdo' => [
            'driver' => 'pgsql',
            'host' => '192.168.241.191',
            'port' => '5432',
            'database' => 'igrmdo',
            'username' => 'igrmdo',
            'password' => 'W0lfverin3mdo!',
            'charset' => 'utf8',
	    'schema' => 'igrmdo',
            'prefix' => '',
        ],
        // 31 = Makasar
        'igrmks' => [
            'driver' => 'pgsql',
            'host' => '192.168.243.191',
            'port' => '5432',
            'database' => 'igrmks',
            'username' => 'igrmks',
            'password' => 'C4pm4rv3lmks!', // C4pm4rv3lmks!
            'charset' => 'utf8',
			'schema' => 'igrmks',
            'prefix' => '',
        ],
        // 32 = Jambi
        'igrjbi' => [
			'driver' => 'pgsql',
            'host' => '192.168.242.191',
            'port' => '5432',
            'database' => 'igrjbi',
            'username' => 'igrjbi',
            'password' => 'B4bygr0otjbi!', // B4bygr0otjbi!
            'charset' => 'utf8',
			'schema' => 'igrjbi',
            'prefix' => '',
        ],
        // 33 = Kendari
        'igrkri' => [
            'driver' => 'pgsql',
            'host' => '192.168.244.191',
            'port' => '5432',
            'database' => 'igrkri',
            'username' => 'igrkri',
            'password' => 'D4redev1lkri!', // D4redev1lkri!
            'charset' => 'utf8',
			'schema' => 'igrkri',
            'prefix' => '',
        ],
        // 34 = Ambon
        'igramb' => [
			'driver' => 'pgsql',
            'host' => '192.168.230.191',
            'port' => '5432',
            'database' => 'igramb',
            'username' => 'igramb',
            'password' => 'L0k1amb!', // L0k1amb!
            'charset' => 'utf8',
            'schema' => 'igramb',
			'prefix' => '',
        ],
        // 35 = Ciputat
        'igrcpt' => [
            'driver' => 'pgsql',
            'host' => '192.168.245.191',
            'port' => '5432',
            'database' => 'igrcpt',
            'username' => 'igrcpt',
            'password' => 'Slvsurf3rcpt!', // Slvsurf3rcpt!
            'charset' => 'utf8',
            'schema' => 'igrcpt',
			'prefix' => '',
        ],
        // 36 = Karawang
        'igrkrw' => [
            'driver' => 'pgsql',
            'host' => '192.168.231.191',
            'port' => '5432',
            'database' => 'igrkrw',
            'username' => 'igrkrw',
            'password' => 'F4lc0nkrw!', // F4lc0nkrw!
            'charset' => 'utf8',
			'schema' => 'igrkrw',
            'prefix' => '',
        ],
        // 37 = Malang
        'igrmlg' => [
            'driver' => 'pgsql',
            'host' => '192.168.246.191',
            'port' => '5432',
            'database' => 'igrmlg',
            'username' => 'igrmlg',
            'password' => 'G4m0r4mlg!', // G4m0r4mlg!
            'charset' => 'utf8',
            'schema' => 'igrmlg',
			'prefix' => '',
        ],
        // 38 = Lampung
        'igrbdl' => [
			'driver' => 'pgsql',
            'host' => '192.168.247.191',
            'port' => '5432',
            'database' => 'igrbdl',
            'username' => 'igrbdl',
            'password' => 'J4rv15bdl!',
            'charset' => 'utf8',
            'schema' => 'igrbdl',
			'prefix' => '',
        ],
        // 39 = Solo - SLO
        'igrslo' => [
            'driver' => 'pgsql',
            'host' => '192.168.248.191',
            'port' => '5432',
            'database' => 'igrslo',
            'username' => 'igrslo',
            'password' => 'Ultr0nslo!', // Ultr0nslo!
            'charset' => 'utf8',
            'schema' => 'igrslo',
			'prefix' => '',
        ],
		// 43 = Sukabumi - SBI
		'igrsbi' => [
			'driver' => 'pgsql',
            'host' => '192.168.251.191',
            'port' => '5432',
            'database' => 'igrsbi',
            'username' => 'igrsbi',
            'password' => 'R0ck3tsbi!', // R0ck3tsbi!
            'charset' => 'utf8',
            'schema' => 'igrsbi',
			'prefix' => '',
		],
        // 44 = Cikokol - CKL
        'igrckl' => [
            'driver' => 'pgsql',
            'host' => '192.168.249.191',
            'port' => '5432',
            'database' => 'igrckl',
            'username' => 'igrckl',
            'password' => 'Sh4ngch1ckl!',
            'charset' => 'utf8',
            'schema' => 'igrckl',
			'prefix' => '',
        ],
		// 46 = Batam - BTM
        'igrbtm' => [
			'driver' => 'pgsql',
            'host' => '192.168.255.191',
            'port' => '5432',
            'database' => 'igrbtm',
            'username' => 'igrbtm',
            'password' => 'N4m0rbtm!', // N4m0rbtm! 
            'charset' => 'utf8',
			'schema' => 'igrbtm',
            'prefix' => '',
        ],
		// 47 = Purwokerto - PWT
        'igrpwt' => [
            'driver' => 'pgsql',
            'host' => '192.168.83.191',
            'port' => '5432',
            'database' => 'igrpwt',
            'username' => 'igrpwt',
            'password' => 'D34dp00lpwt!', // D34dp00lpwt! 
            'charset' => 'utf8',
			'schema' => 'igrpwt',
            'prefix' => '',
        ],
		// 48 = Bali - BLI
        'igrbli' => [
            'driver' => 'pgsql',
            'host' => '192.168.148.191',
            'port' => '5432',
            'database' => 'igrbli',
            'username' => 'igrbli',
            'password' => 'B4l1Un1t3sp0rt!',
            'charset' => 'utf8',
			'schema' => 'igrbli',
            'prefix' => '',
        ],
		// 50 = Gorontalo - GTO
        'igrgto' => [
            'driver' => 'pgsql',
            'host' => '192.168.150.191',
            'port' => '5432',
            'database' => 'igrgto',
            'username' => 'igrgto',
            'password' => 'MouseZebra76to_', 
            'charset' => 'utf8',
			'schema' => 'igrgto',
            'prefix' => '',
        ],
		// 1A = SPI BALARAJA - SPITGR1A
		'spitgr1A' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.178',
            'port' => '5432',
            'database' => 'spitgr1a',
            'username' => 'spitgr1a',
            'password' => 'Tgrt4rg4ry3n!',
            'charset' => 'utf8',
            'schema' => 'spitgr1a',
			'prefix' => '',
		],
		// 1B = SPI MAKASAR - SPIMKS1B
		'spimks1B' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.240',
            'port' => '5432',
            'database' => 'spimks1b',
            'username' => 'spimks1b',
            'password' => 'Mksst4rk!',
            'charset' => 'utf8',
            'schema' => 'spimks1b',
			'prefix' => '',
		],
		// 1C = SPI KARAWANG - SPIKRW1C
		'spikrw1C' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.141',
            'port' => '5432',
            'database' => 'spikrw1c',
            'username' => 'spikrw1c',
            'password' => 'Krwl4nn1st3r!',
            'charset' => 'utf8',
            'schema' => 'spikrw1c',
			'prefix' => '',
		],
		// 1D = SPI SURABAYA - SPISBY1D
		'spisby1D' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.147',
            'port' => '5432',
            'database' => 'spisby1d',
            'username' => 'spisby1d',
            'password' => 'Sbytyr3ll!',
            'charset' => 'utf8',
            'schema' => 'spisby1d',
			'prefix' => '',
		],
		// 1E = SPI MEDAN - SPIMDN1E
		'spimdn1E' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.166',
            'port' => '5432',
            'database' => 'spimdn1e',
            'username' => 'spimdn1e',
            'password' => 'Mdnm4rt3ll!',
            'charset' => 'utf8',
            'schema' => 'spimdn1e',
			'prefix' => '',
		],
		// 1F = SPI MANADO - SPIMDO1F
		'spimdo1F' => [
			'driver' => 'pgsql',
            'host' => '172.31.90.66',
            'port' => '5432',
            'database' => 'spimdo1f',
            'username' => 'spimdo1f',
            'password' => 'Md04rryn!',
            'charset' => 'utf8',
            'schema' => 'spimdo1f',
			'prefix' => '',
		],
		// 1G = SPI BANDUNG - SPIBDG1G
		'spibdg1G' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.154',
            'port' => '5432',
            'database' => 'spibdg1g',
            'username' => 'spibdg1g',
            'password' => 'Bdggr3yj0y!',
            'charset' => 'utf8',
            'schema' => 'spibdg1g',
			'prefix' => '',
		],
        // 1H = SPI MALANG - SPIMLG1H
        'spimlg1H' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.244',
            'port' => '5432',
            'database' => 'spimlg1h',
            'username' => 'spimlg1h',
            'password' => 'MlgB4r4th30n!',
            'charset' => 'utf8',
            'schema' => 'spimlg1h',
			'prefix' => '',
		],
		// 1I = SPI CIPINANG - SPICPG1I
		'spicpg1I' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.162',
            'port' => '5432',
            'database' => 'spicpg1i',
            'username' => 'spicpg1i',
            'password' => 'CpgTully!',
            'charset' => 'utf8',
            'schema' => 'spicpg1i',
			'prefix' => '',
		],
		// 1J = SPI SOLO - SPISLO1I
		'spislo1J' => [
			'driver' => 'pgsql',
			'host' => '172.31.146.220',
			'port' => '5432',
			'database' => 'spislo1j',
			'username' => 'spislo1j',
			'password' => 'Sl0c0l3!',
			'charset' => 'utf8',
			'schema' => 'spislo1j',
			'prefix' => '',
		],
		// 1K = SPI BEKASI - SPIBKS1K
		'spibks1K' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.145',
            'port' => '5432',
            'database' => 'spibks1k',
            'username' => 'spibks1k',
            'password' => 'Bksw3st3rl1ng!',
            'charset' => 'utf8',
            'schema' => 'spibks1k',
			'prefix' => '',
		],
		// 1L = SPI SAMARINDA - SPISMD1L
		'spismd1L' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.208',
            'port' => '5432',
            'database' => 'spismd1l',
            'username' => 'spismd1l',
            'password' => 'Smdt3ss4r10n!',
            'charset' => 'utf8',
            'schema' => 'spismd1l',
			'prefix' => '',
		],
		// 1M = SPI BANJARMASIN - SPIBMS1M
		'spibms1M' => [
			'driver' => 'pgsql',
            'host' => '172.31.147.147',
            'port' => '5432',
            'database' => 'spibms1m',
            'username' => 'spibms1m',
            'password' => 'Bmssunfyr3!',
            'charset' => 'utf8',
            'schema' => 'spibms1m',
			'prefix' => '',
		],
		// 1N = SPI SEMARANG - SPISMG1N
		'spismg1N' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.175',
            'port' => '5432',
            'database' => 'spismg1n',
            'username' => 'spismg1n',
            'password' => 'Smgh1ght0w3r!',
            'charset' => 'utf8',
            'schema' => 'spismg1n',
			'prefix' => '',
        ],
		// 1O = SPI YOGYAKARTA - SPIYOG1O
		'spiyog1O' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.236',
            'port' => '5432',
            'database' => 'spiyog1o',
            'username' => 'spiyog1o',
            'password' => 'Y0gr33d!',
            'charset' => 'utf8',
            'schema' => 'spiyog1o',
			'prefix' => '',
		],
		// 1P = SPI TANGERANG - SPITGR1P
		'spitgr1P' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.211',
            'port' => '5432',
            'database' => 'spitgr1p',
            'username' => 'spitgr1p',
            'password' => 'Tgrrh43nyr4!',
            'charset' => 'utf8',
            'schema' => 'spitgr1p',
			'prefix' => '',
		],
		// 1Q = SPI BOGOR - SPIBGR1Q
		'spibgr1Q' => [
			'driver' => 'pgsql',
            'host' => '172.31.146.223',
            'port' => '5432',
            'database' => 'spibgr1q',
            'username' => 'spibgr1q',
            'password' => 'Bgrc4r4x3s!',
            'charset' => 'utf8',
            'schema' => 'spibgr1q',
			'prefix' => '',
		],
		// 1R = SPI LAMPUNG - SPIBDL1R
		'spibdl1R' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.253',
            'port' => '5432',
            'database' => 'spibdl1r',
            'username' => 'spibdl1r',
            'password' => 'Bdlslv3rw1ng!',
            'charset' => 'utf8',
            'schema' => 'spibdl1r',
			'prefix' => '',
        ],
		// 1S = SPI CIKOKOL - SPICKL1S
		'spickl1S' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.142',
            'port' => '5432',
            'database' => 'spickl1s',
            'username' => 'spickl1s',
            'password' => 'Ckltyr4x!',
            'charset' => 'utf8',
            'schema' => 'spickl1s',
			'prefix' => '',
        ],
		// 1T = SPI SUKABUMI - SPISBI1T
		'spisbi1T' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.165',
            'port' => '5432',
            'database' => 'spisbi1t',
            'username' => 'spisbi1t',
            'password' => 'Sb1dr34mfyr3!',
            'charset' => 'utf8',
            'schema' => 'spisbi1t',
			'prefix' => '',
        ],
		// 1U = SPI BANDUNG - SPIBDG1U
		'spibdg1U' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.139',
            'port' => '5432',
            'database' => 'spibdg1u',
            'username' => 'spibdg1u',
            'password' => 'Bdgc4rgyll!',
            'charset' => 'utf8',
            'schema' => 'spibdg1u',
			'prefix' => '',
        ],
		// 1V = SPI CIREBON - SPIBDG1V
		'spibdg1V' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.245',
            'port' => '5432',
            'database' => 'spibdg1v',
            'username' => 'spibdg1v',
            'password' => 'Barber3Salutebd9',
            'charset' => 'utf8',
            'schema' => 'spibdg1v',
			'prefix' => '',
        ],
		// 1W = SPI BANDUNG - SPIBDG1W
		'spibdg1W' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.246',
            'port' => '5432',
            'database' => 'spibdg1w',
            'username' => 'spibdg1w',
            'password' => 'B4ndun994rut1w!',
            'charset' => 'utf8',
            'schema' => 'spibdg1w',
			'prefix' => '',
        ],
		// 1Y = SPI INDRAMAYU - SPIBDG1Y
		'spibdg1Y' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.205',
            'port' => '5432',
            'database' => 'spibdg1y',
            'username' => 'spibdg1y',
            'password' => 'DeviateBlog8s1y!',
            'charset' => 'utf8',
            'schema' => 'spibdg1y',
			'prefix' => '',
        ],
		// 1Z = SPI KEMAYORAN - SPIKMY1Z
		'spikmy1Z' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.172',
            'port' => '5432',
            'database' => 'spikmy1z',
            'username' => 'spikmy1z',
            'password' => 'Kmyb33sbury!',
            'charset' => 'utf8',
            'schema' => 'spikmy1z',
			'prefix' => '',
        ],
		// 2A = SPI CIPUTAT 2 - SPICPT2A
		'spicpt2A' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.175',
            'port' => '5432',
            'database' => 'spicpt2a',
            'username' => 'spicpt2a',
            'password' => 'Cpts34sm0k3!',
            'charset' => 'utf8',
            'schema' => 'spicpt2a',
			'prefix' => '',
        ],
		// 2B = SPI CIKOKOL 2 - SPICKL2B
		'spickl2B' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.201',
            'port' => '5432',
            'database' => 'spickl2b',
            'username' => 'spickl2b',
            'password' => 'Cryptic2Modular',
            'charset' => 'utf8',
            'schema' => 'spickl2b',
			'prefix' => '',
        ],
		// 2C = SPI MALANG 2 - SPIMLG2C
		'spimlg2C' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.213',
            'port' => '5432',
            'database' => 'spimlg2c',
            'username' => 'spimlg2c',
            'password' => 'MlgTulun949un9@',
            'charset' => 'utf8',
            'schema' => 'spimlg2c',
			'prefix' => '',
        ],
		// 2D = SPISBY2D
		'spisby2D' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.137',
            'port' => '5432',
            'database' => 'spisby2d',
            'username' => 'spisby2d',
            'password' => 'Su93n9R4hyUsby#',
            'charset' => 'utf8',
            'schema' => 'spisby2d',
			'prefix' => '',
        ],
		// 2E = SPISBY2E
		'spisby2E' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.254',
            'port' => '5432',
            'database' => 'spisby2e',
            'username' => 'spisby2e',
            'password' => 'J0mb4n9J4mb1ng!',
            'charset' => 'utf8',
            'schema' => 'spisby2e',
			'prefix' => '',
        ],
		// 2F = SPISMG2F
		'spismg2F' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.163',
            'port' => '5432',
            'database' => 'spismg2f',
            'username' => 'spismg2f',
            'password' => 'FNP90AR57M4C11!',
            'charset' => 'utf8',
            'schema' => 'spismg2f',
			'prefix' => '',
        ],
		// 2G = SPI SOLO 2 - SPISLO2G
		'spislo2G' => [
            'driver' => 'pgsql',
            'host' => '172.31.146.218',
            'port' => '5432',
            'database' => 'spislo2g',
            'username' => 'spislo2g',
            'password' => 'Sl0levelingsl@3',
            'charset' => 'utf8',
            'schema' => 'spislo2g',
			'prefix' => '',
        ],
		// 2H = SPIBDG2H
		'spibdg2H' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.209',
            'port' => '5432',
            'database' => 'spibdg2h',
            'username' => 'spibdg2h',
            'password' => 'B4n9B4NgB@n9TT$',
            'charset' => 'utf8',
            'schema' => 'spibdg2h',
			'prefix' => '',
        ],
		// 2I = SPISMG2I
		'spismg2I' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.237',
            'port' => '5432',
            'database' => 'spismg2i',
            'username' => 'spismg2i',
            'password' => 'L0ntoN9L3Mpr4k!',
            'charset' => 'utf8',
            'schema' => 'spismg2i',
			'prefix' => '',
        ],
		// 2J = SPISMG2J
		'spismg2J' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.199',
            'port' => '5432',
            'database' => 'spismg2j',
            'username' => 'spismg2j',
            'password' => '!4Ku5uK473!ur89',
            'charset' => 'utf8',
            'schema' => 'spismg2j',
			'prefix' => '',
        ],
		// 2K = SPIBDG2K
		'spibdg2K' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.183',
            'port' => '5432',
            'database' => 'spibdg2k',
            'username' => 'spibdg2k',
            'password' => '9IClamys0l4i!de',
            'charset' => 'utf8',
            'schema' => 'spibdg2k',
			'prefix' => '',
        ],
		// 2L = SPICKL2L
		'spickl2L' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.251',
            'port' => '5432',
            'database' => 'spickl2l',
            'username' => 'spickl2l',
            'password' => 'AK47CK1sc4r9LK!',
            'charset' => 'utf8',
            'schema' => 'spickl2l',
			'prefix' => '',
        ],
		// 2N = SPI SOLO 2N - SPISLO2N
		'spislo2N' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.171',
            'port' => '5432',
            'database' => 'spislo2n',
            'username' => 'spislo2n',
            'password' => '4yaMP4n994ng321',
            'charset' => 'utf8',
            'schema' => 'spislo2n',
			'prefix' => '',
        ],
		// 2O = SPISBY2O
		'spisby2O' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.166',
            'port' => '5432',
            'database' => 'spisby2o',
            'username' => 'spisby2o',
            'password' => 'T4hUT3!oR8l0k19',
            'charset' => 'utf8',
            'schema' => 'spisby2o',
			'prefix' => '',
        ],
		// 2P = SPIBDG2P
		'spibdg2P' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.216',
            'port' => '5432',
            'database' => 'spibdg2p',
            'username' => 'spibdg2p',
            'password' => 'Pr3M!umC0FF3e81N',
            'charset' => 'utf8',
            'schema' => 'spibdg2p',
			'prefix' => '',
        ],
		// 2Q = SPIMLG2Q
		'spimlg2Q' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.151',
            'port' => '5432',
            'database' => 'spimlg2q',
            'username' => 'spimlg2q',
            'password' => '12W4j1kkl3t!k21',
            'charset' => 'utf8',
            'schema' => 'spimlg2q',
			'prefix' => '',
        ],
		// 2R = SPICKL2R
		'spickl2R' => [
            'driver' => 'pgsql',
            'host' => '172.31.147.196',
            'port' => '5432',
            'database' => 'spickl2r',
            'username' => 'spickl2r',
            'password' => 'K4mPun9M3L4yu7!',
            'charset' => 'utf8',
            'schema' => 'spickl2r',
			'prefix' => '',
        ],
		// AA = SPIXBKSAA
		'spixbksAA' => [
            'driver' => 'pgsql',
            'host' => '172.31.139.229',
            'port' => '5432',
            'database' => 'spixbksaa',
            'username' => 'spixbksaa',
            'password' => 'Es!T3h!M4n!S123',
            'charset' => 'utf8',
            'schema' => 'spixbksaa',
			'prefix' => '',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
    */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer set of commands than a typical key-value systems
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [

        'cluster' => false,

        'default' => [
            'host'     => env('REDIS_HOST', 'localhost'),
            'password' => env('REDIS_PASSWOcmdRD', null),
            'port'     => env('REDIS_PORT', 6379),
            'database' => 0,
        ],

    ],

];
