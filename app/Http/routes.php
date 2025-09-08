<?php
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It's a breeze. Simply tell Laravel the URIs it should respond to
| and give it the controller to call when that URI is requested.
|
*/

Route::get('/', function () {
    return view('welcome');
});

//UPLOAD PB DARI KLIK IGR KE ORACLE CABANG
Route::post('upload', 'FakeController@uploadPB_v2');
Route::post('uploadv2', 'FakeController@uploadPB_v2');
Route::post('upload_KonvAtas', 'FakeController@uploadPB_NEW_KonvAtas');
Route::post('upload-pg', 'FakeController@uploadPB_Postgre');
Route::post('uploadTMI', 'FakeController@uploadPB_TMI');

//UPDATE STATUS DARI PB IDM KE MYSQL WEBKLIK
Route::post('update', 'FakeController@updateStatus');
Route::post('push-refund', 'FakeController@pushRefund');
Route::post('get-pb', 'FakeController@getPBKlikSPI');
Route::post('getAlamat','FakeController@getAlamat');
Route::post('getAlamatSPI','FakeController@getAlamatSPI');
Route::post('terimaPesanan','FakeController@updateTerimaPesanan_NEW');

//INQUIRY MEMBER ONLINE
Route::post('inquiry-member', 'FakeController@InquiryMemberOnline');
Route::post('inquiry-member-by-code', 'FakeController@InquiryMemberOnlineByMember');

// Tes Pengiriman Email
Route::get('sendemail', function () {
    $iLogs = array();
    $iLogs['ip_client'] = '192.168.6.154';
    $iLogs['ip_server'] = '172.31.1.32';
    $iLogs['function'] = 'Test Email';
    $iLogs['url'] = '172.31.1.32/aldoapi/public/sendemail';
    $iLogs['method'] = 'GET';
    $iLogs['response'] = 'SUKSES!!!';
    $iLogs['create_dt'] = \Carbon\Carbon::now();
    $iLogs['create_by'] = 'API';

    Mail::queue('email.exception', $iLogs, function ($message) {

        $message->from(env('MAIL_FROM'), env('MAIL_NAME'));
        $message->to('roynaldo@indomaret.co.id')->subject('LOG API KlikIndogrosir');
        //$message->cc($address);
    });

    return "Your email has been sent successfully";

});
// ---------------------------------------------------------------------------------------------------------------------

// MBOH
Route::get('coba', function () {
    /*$klikCon = 'klikigr';
    $con = 'simkmy';
    $expDate = Carbon::today()->subDays(20);
    $noPB = '45160/odr/01/2021/app';
    $kdCabang = '18';
    $member = 'F14992';

    $getTgl = DB::connection($con)->select(DB::raw('SELECT trunc(sysdate) as tglnow FROM DUAL'));
    $tglNow = $getTgl[0]->tglnow;

    return  $tglNow;
	*/
	/*
	$url = "http://172.20.28.14:2150/testing"; // telegram
	$postData["message"] = "Kendala PB Testing Lagi";
	
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'Content-Type: application/x-www-form-urlencoded'
	));
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

	//execute post
	$result = curl_exec($ch);
	
	//close connection
	curl_close($ch);
	
	return $result;
	*/
	dd(config('global_var.db_postgre'));
	return json_encode(config('global_var.db_postgre'));
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Koneksi Database KIGR, IGR dan ALDO-API
Route::get('tesCon', function () {
    $con = '';

    $arrIGR = array('00',
	    '01','03','04','05','06','15','16','17','18','20','21','22','25','26','27','28','31','32','33','34','35','36','37','38','39','43','44','46','47','48','50', // '51',
		'1A','1B','1C','1D','1E','1F','1G','1H','1I','1J','1K','1L','1M','1N','1O','1P','1Q','1R','1S','1T','1U','1V','1W','1Y','1Z','2A','2B','2C','2D','2E','2F','2G','2H','2I','2J','2K','2L','2M','2N','2O','2P','2Q','2R','AA','AC',
		'96','99');

    foreach ($arrIGR as $igr_code) {
        try {
			$con = config('ora_connection.'.$igr_code);
            
            if ($igr_code == '00' || $igr_code == '98' || $igr_code == '97' || $igr_code == '96') {
                $tes = DB::connection($con)->table('transaction_headers')->first();
            } else if ($igr_code == '99'){
                $tes = DB::connection($con)->table('logs_aldoapi')->first();
			} else if ($igr_code == '91'){
                $tes = DB::connection($con)->table('tbmaster_cabang')->first();
			} else if ($igr_code == '1F' || $igr_code == '2M' || $igr_code == 'AC') {
				continue;
			} else {
                $tes = DB::connection($con)->table('tbtr_obi_h')->first();
            }
			/*
			else if ($igr_code == '05') {
				$tes = DB::connection($con)->table('payment_klikigr')->first();
				echo $igr_code . '-' . $con . ' : SUKSES!<br>';
				$con = config('pg_connection.'.$igr_code);
				$tes = DB::connection($con)->table('payment_klikigr')->first();
			}
			*/
			
            echo $igr_code . '-' . $con . ' : SUKSES!<br>';
			
            $con = config('ora_connection.'.$igr_code);
        } catch (\Exception $e) {
            echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
            continue;
        }
    }
    return "OK!";
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Update Status Klik Indogrosir
Route::get('tesJob', function () {
    $klikCon = 'klikigr';
    $kdCabangError = '';

    try {
        $strQuery = '';
		$strQuery .= ' SELECT DISTINCT ';
		$strQuery .= '        h.kode_transaksi kode_transaksi, ';
		$strQuery .= '        h.kode_cabang kode_cabang, ';
		$strQuery .= '        h.tgl_transaksi tgl_transaksi, ';
		$strQuery .= '        h.status_id status_id, ';
		$strQuery .= '        h.no_pb no_pb, ';
		$strQuery .= '        o.nama_file nama_file ';
		$strQuery .= ' FROM transaction_headers as h ';
		$strQuery .= ' JOIN transaction_details as d ';
		$strQuery .= ' ON h.kode_transaksi = d.kode_transaksi ';
		$strQuery .= ' JOIN transaction_downloads as o ';
		$strQuery .= ' ON h.kode_transaksi = o.kode_transaksi ';
		$strQuery .= ' WHERE h.kode_transaksi = 345622 ';
		$strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';

		$mySqlPB = DB::connection($klikCon)->select(DB::raw($strQuery));	
    }
    catch (\Exception $e){
        $this->insertLogs('cek:status', 'cek:status', 'GAGAL! ' . $e);
        return "$e";
    }
	
	if(count($mySqlPB) > 0) {
        foreach ($mySqlPB as $PB) {
            $con = '0';
            $idTrans = $PB->kode_transaksi;
            $igr_code = $PB->kode_cabang;
            $status = $PB->status_id;

            $noPB = $PB->no_pb;

            echo("NOPB-1 : $noPB <br>");

            if($noPB == '') {
                $namafile = $PB->nama_file;
                $tmp = explode('_', $namafile);
                $namafile2 = $tmp[count($tmp) - 1];
                $tmp = explode('.', $namafile2);
                $noPB = str_replace('-', '/', $tmp[0]);    
            }

            $noPB = strtoupper($noPB);
            $noPB2 = strtoupper($noPB);
            $noPB = str_replace('/WEB', '', $noPB);
            $noPB = str_replace('/APP', '', $noPB);

            $keterangan = '';
            $ketAmbil = '';

            if ($kdCabangError == $igr_code){
                continue;
            }

            $con = config('ora_connection.'.$igr_code);

            if ($con != '0') {
                try {
                    $oraPB = DB::connection($con)->table('tbtr_obi_h')
								->leftJoin('tbtr_jualheader', function ($join) {
									$join->on('obi_nostruk', '=', 'jh_transactionno');
                                    $join->on('TRUNC(obi_tglstruk)', '=', 'TRUNC(jh_transactiondate)');
                                    $join->on('obi_kdmember', '=', 'jh_cus_kodemember');
                                    $join->on('obi_kdstation', '=', 'jh_cashierstation');
                                    $join->on('obi_tipe', '=', 'jh_transactiontype');
                                })
								->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $idTrans. '%\') ')
								->whereRaw("obi_kodeigr = '" . $igr_code . "' ")
								->first();
                }
                catch (\Exception $e){
                    $kdCabangError = $igr_code;
                    continue;
                }
				
				if (!empty($oraPB)) {
                    if ($oraPB->obi_freeongkir == 'T') {
                        $ketAmbil = 'Diambil';
                    } else {
                        $ketAmbil = 'Dikirim';
                    }

                    $newStatus = '0';
                    switch (substr($oraPB->obi_recid,0,1)) {
						case '1' :                      // Siap Picking
							$newStatus = '2'; 
							$keterangan = 'Sedang Dikemas'; 
							break;    // -> '2'
						case '2' :                      // Siap Packing
							$newStatus = '2'; 
							$keterangan = 'Sedang Dikemas'; 
							break;    // -> '2'
						case '3' :                      // Siap Draft Struk
							$newStatus = '3'; 
							$keterangan = 'Pengemasan Selesai'; 
							break;    // -> '3'
						case '4' :                      // Konfirmasi Pembayaran
							$newStatus = '4'; 
							$keterangan = 'Menunggu Konfirmasi Pembayaran'; 
							break;    // -> '4'
						case '5' :                      // Siap Struk
							$newStatus = '5'; 
							$keterangan = 'Pembayaran Diterima'; 
							break;    // -> '5'
						case '6' :                      // Selesai Struk
							$newStatus = '6'; 
							$keterangan = 'Pesanan Siap ' . $ketAmbil; 
							break;    // -> '6'
						case 'B' :                      // Transaksi Batal
							$newStatus = '9'; 
							$keterangan = 'Pesanan Dibatalkan, ' . $oraPB->obi_alasanbtl; 
							break;    // -> '9'
						case '7' :                      // Set Ongkir
							$newStatus = '3'; 
							$keterangan = 'Picking Selesai'; 
							break;    // -> '3'
						default :
							$newStatus = '1';
							$keterangan = 'Pesanan Diterima di KlikIndogrosir'; 
					}

                    if ($status != $newStatus) {
                        try{
                            DB::connection($klikCon)->table('transaction_headers')
                                ->where('kode_transaksi', '=', $idTrans)
                                ->update(['status_id' => $newStatus,
                                    'tgl_picking' => $oraPB->obi_sendpick,
                                    'shipping_fee' => $oraPB->obi_ekspedisi,
                                    'tgl_struk' => $oraPB->jh_create_dt,
                                    'tgl_draftstruk' => $oraPB->obi_draftstruk,
                                    'updated_at' => Carbon::now()]);

                            DB::connection($klikCon)->table('log_status_order')
                                ->insert(['kode_cabang' => $igr_code,
                                    'kode_trans' => $idTrans,
                                    'status' => $newStatus,
                                    'keterangan' => $keterangan,
                                    'created_at' => Carbon::now()]);
                        }
                        catch (\Exception $e){
                            $kdCabangError = $igr_code;
                            echo("ERR: ");
                            continue;
                        }
                    }
                    
                }
            }
        }
        return 'DONE';
    }
    else {
        return 'EMPTY';
    }
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Realisasi Item yang terpicking
Route::get('tesReal', function () {
    $klikCon = 'klikigr';
    $expDate = Carbon::today()->subDays(39);

    try {
        $mySqlPB = DB::connection($klikCon)->table('transaction_downloads AS d')
            ->join('transaction_headers AS h', function($join){
                $join->on('h.kode_transaksi','=', 'd.kode_transaksi');
            })
            ->whereIn('h.status_id', [6, 7, 8, 9])
            ->whereDate('h.tgl_transaksi', '>=', $expDate)
            ->where('h.kode_transaksi','=','225383')
            /*->where((DB::raw('(SELECT count(1) 
                            FROM transaction_details AS de 
                           WHERE h.kode_transaksi = de.kode_transaksi
                             AND de.margin IS NULL AND de.dpp_amt IS NULL)')), '>', 0)
            */
            ->orderBy('h.kode_cabang', 'asc')
            ->get();
        // dd($mySqlPB);
    } catch (\Exception $e) {
        return "$e";
    }

    if (count($mySqlPB) > 0) {
        foreach ($mySqlPB as $PB) {
            $con = '0';
            $idTrans = $PB->kode_transaksi;
            $igr_code = $PB->kode_cabang;
            $status = $PB->status_id;

            $noPB = $PB->no_pb;

            if($noPB == '') {
                $namafile = $PB->nama_file;
                $tmp = explode('_', $namafile);
                $namafile2 = $tmp[count($tmp) - 1];
                $tmp = explode('.', $namafile2);
                $noPB = str_replace('-', '/', $tmp[0]);    
            }            

            $noPB = strtoupper($noPB);
            $noPB = str_replace('/WEB', '', $noPB);
            $noPB = str_replace('/APP', '', $noPB); 

            $con = config('ora_connection.'.$igr_code);

            if ($con != '0') {
                Try {

                    $cekTrans = DB::connection($con)->table('tbtr_obi_h')
                        ->select('CASE WHEN TRUNC(sysdate) = TRUNC(obi_tglstruk) THEN 1 ELSE 0 END status',
                                 'CASE WHEN UPPER(obi_nopb) LIKE \'%ODR%\' OR UPPER(obi_nopb) LIKE \'%COR%\' THEN 1 ELSE 0 END jenis'
                            )
                        ->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $noPB. '%\') ')
                        ->first();

                    $tableJualDetail = "";
                    
                    if (!empty($cekTrans)) {
                        if ($cekTrans->status == 1) {
                            if ($cekTrans->jenis == 1) {
                                $tableJualDetail = 'tbtr_jualdetail';    
                            }
                            else {
                                $tableJualDetail = 'tbtr_jualdetail_interface';    
                            }
                        }
                        else {
                            $tableJualDetail = 'tbtr_jualdetail';
                        }
                    }
                    else {
                        $tableJualDetail = 'tbtr_jualdetail';
                    }

                    $oraPB = DB::connection($con)->table('tbtr_obi_h h')
                        ->select('d.obi_prdcd prdcd', 
                                'COALESCE(trjd_quantity, 0) qty_real', 
                                'COALESCE(ROUND(trjd_unitprice, 2) - COALESCE(trjd_discount,0)/trjd_quantity, 0) unit_price',
                                'COALESCE(ROUND(trjd_baseprice, 2), 0) base_price',
                                'COALESCE(prd_flagbkp1,\'N\') || COALESCE(prd_flagbkp2,\'N\') flagpkp',
                                'obi_qtyrealisasi qty_obi',
                                'COALESCE(d.obi_hargasatuan,0) dpp_amt',
                                'COALESCE(d.obi_ppn,0) ppn_amt',
                                'prd_frac frac')
                        ->join('tbtr_obi_d d', function ($join) {
                            $join->on('h.obi_notrans', '=', 'd.obi_notrans');
                            $join->on('TRUNC(h.obi_tgltrans)', '=', 'TRUNC(d.obi_tgltrans)');
                        })
                        ->join('tbmaster_prodmast pr', function ($join) {
                            $join->on('d.obi_prdcd', '=', 'pr.prd_prdcd');
                        })
                        ->leftJoin($tableJualDetail, function ($join) {
                            $join->on('h.obi_nostruk', '=', 'trjd_transactionno');
                            $join->on('TRUNC(h.obi_tglstruk)', '=', 'TRUNC(trjd_transactiondate)');
                            $join->on('h.obi_kdmember', '=', 'trjd_cus_kodemember');
                            $join->on('h.obi_kdstation', '=', 'trjd_cashierstation');
                            $join->on('d.obi_prdcd', '=', 'trjd_prdcd');
                            $join->on('h.obi_tipe', '=', 'trjd_transactiontype');
                        })
                        ->whereRaw('UPPER(h.obi_nopb) LIKE UPPER(\'%' . $noPB. '%\') ')
                        ->whereRaw('d.obi_qtyrealisasi >= 0')
                        ->get();
                    // dd($oraPB);
                } catch (\Exception $e) {
                    dd($e);
                    continue;
                }

                if (count($oraPB) != 0) {

                    foreach ($oraPB as $PBreal) {
                        $plu = $PBreal->prdcd;
                    
                        $realOBI = round($PBreal->qty_obi / $PBreal->frac);

                        if ($realOBI == 0){
                            $realOBI = $PBreal->qty_obi;
                        }
                                                
                        $real = $PBreal->qty_real;

                        if ($real > $realOBI) {
                            $real = $realOBI;
                        }

                        $uprice = $PBreal->unit_price;
                        $base = $PBreal->base_price;

                        if ($uprice == 0) {
                            $uprice = $PBreal->dpp_amt + $PBreal->ppn_amt;
                            $uprice = $uprice * $PBreal->frac;
                        }                        
                        
                        if ($PBreal->flagpkp == 'YY') {
                            if ($real > 0 ) {
                                $margin = $uprice - round($base * 1.1, 2);
                            } else {
                                $margin = 0;
                            } 
                            $uprice = round($uprice / 1.1, 2);
                            $dpp_amt = $uprice;
                            $ppn_amt = round($uprice * 0.1, 2);
                            
                        } else {
                            if ($real > 0 ) {
                                $margin = $uprice - $base;
                            } else {
                                $margin = 0;
                            }
                            $dpp_amt = $uprice;
                            $ppn_amt = 0;
                        }                        

                        try {
                            DB::connection($klikCon)->table('transaction_details')
                                ->where('kode_transaksi', '=', $idTrans)
                                ->where('PLU', '=', $plu)
                                ->update(['qty_realisasi' => $real,
                                          'margin' => $margin,
                                          'dpp_amt' => $dpp_amt,
                                          'ppn_amt' => $ppn_amt,
                                          'updated_at' => Carbon::now()
                                          ]);
                        }
                        catch (\Exception $e){
                            continue;
                        }
                    }
                }
            }
        }
        return '<br> OKE :)';
    } else {
        return 'NOT FOUND PB';
    }
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Check Status Download PB KlikIGR
Route::get('checkStatusDownload', function () {
    $klikCon = 'klikigr';

    try {
        $mySqlPB = DB::connection($klikCon)->table('transaction_downloads AS d')
            ->join('transaction_headers AS h', function ($join) {
                $join->on('h.kode_transaksi', '=', 'd.kode_transaksi');
            })
            ->whereRaw('month(h.tgl_transaksi) >= month(sysdate()) - 2')
            ->whereRaw('year(h.tgl_transaksi) = year(sysdate())')
            ->orderBy('h.kode_cabang', 'asc')
            ->get();
    } catch (\Exception $e) {
        return "$e";
    }

    if (count($mySqlPB) > 0) {
        foreach ($mySqlPB as $PB) {
            $con = '0';
            $idTrans = $PB->kode_transaksi;
            $igr_code = $PB->kode_cabang;
            $time = strtotime($PB->tgl_transaksi);
            $tglPB = date('d-m-Y', $time);

            $namafile = $PB->nama_file;
            $tmp = explode('_', $namafile);
            $namafile2 = $tmp[count($tmp) - 1];
            $tmp = explode('.', $namafile2);
            $nomorPB = $tmp[0];
            $noPB = str_replace('-', '/', $tmp[0]);

            $con = config('ora_connection.'.$igr_code);

            if ($con != '0') {
                try {
                    $oraPB = DB::connection($con)->table('tbtr_obi_h')
                        ->where('obi_nopb', $noPB)
                        ->where('to_char(obi_tglpb, \'DD-MM-RRRR\')', $tglPB)
                        ->first();
                } catch (\Exception $e) {
                    echo "-err+$noPB+$igr_code+SELECT+ORA-<br>";
                    continue;
                }

                if (!empty($oraPB)) {
                    //echo "-err+$noPB+$igr_code+ FOUND- <br>";
                    try {
                        DB::connection($klikCon)->table('transaction_downloads')
                            ->where('kode_transaksi', '=', $idTrans)
                            ->update(['status_pbidm' => 1,
                                'updated_at' => Carbon::now()]);
                    } catch (\Exception $e) {
                        continue;
                    }
                } else {
                    echo "-err+$noPB+$igr_code+NOT FOUND- <br>";
                    try {
                        DB::connection($klikCon)->table('transaction_downloads')
                            ->where('kode_transaksi', '=', $idTrans)
                            ->update(['status_pbidm' => 0,
                                'updated_at' => Carbon::now()]);
                    } catch (\Exception $e) {
                        continue;
                    }
                }
            }
        }
        return 'DONE';
    } else {
        return 'EMPTY';
    }
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Update Data Ongkir ke Cabnang IGR
Route::get('tesOngkir', function () {
    if (Schema::connection('klikigr')->hasTable('cabang_ongkir') == false or
        Schema::connection('klikigr')->hasTable('master_kendaraan') == false or
        Schema::connection('klikigr')->hasTable('ongkir_details') == false
    ) {
        return "TABLE DOESN'T EXISTS";
    }

    $masterCabang = DB::connection('klikigr')->table('cabang_ongkir')
        ->get();

    foreach ($masterCabang as $cabang) {
        echo "<br>$cabang->pulau";

        $arrCabang = explode(',', $cabang->kode_cabang);

        foreach ($arrCabang as $igr_code) {
            $con = config('ora_connection.'.$igr_code);

            try {
                DB::connection($con)->table('tbmaster_obi_ekspedisi')->delete();
                DB::connection($con)->table('tbmaster_obi_zona')->delete();
            } catch (\Exception $e) {
            }


            $cekKendaraan = DB::connection($con)->table('tbmaster_obi_zona')
                ->join('tbmaster_obi_ekspedisi', function ($join) {
                    $join->on('toz_kodeekspedisi', '=', 'eks_kodeekspedisi');
                })
                ->count();

            echo "<br> Cabang $igr_code = $cekKendaraan";

            if ($cekKendaraan == 0) {
                $inputToEkspedisi = array();
                $inputToZona = array();

                $getData = DB::connection('klikigr')->table('ongkir_details as od')
                    ->join('master_kendaraan as mk', function ($join) {
                        $join->on('od.kendaraan_id', '=', 'mk.id');
                    })
                    ->join('cabang_ongkir as co', function ($join) {
                        $join->on('od.pulau_id', '=', 'co.id');
                    })
                    ->where('co.kode_cabang', 'like', '%' . $igr_code . '%')
                    ->get();

                echo " - " . count($getData);

                foreach ($getData as $data) {
                    $iKendaraan['eks_kodeigr'] = $igr_code;
                    $iKendaraan['eks_kodeekspedisi'] = str_pad($data->kendaraan_id, 3, '0', STR_PAD_LEFT);
                    $iKendaraan['eks_namaekspedisi'] = strtoupper($data->nama);
                    $iKendaraan['eks_create_by'] = 'JOB';
                    $iKendaraan['eks_create_dt'] = $data->created_at;
                    $iKendaraan['eks_modify_by'] = null;
                    $iKendaraan['eks_modify_dt'] = null;
                    $iKendaraan['eks_upload_dt'] = Carbon::today();

                    if (not(in_array($iKendaraan, $inputToEkspedisi))) {
                        array_push($inputToEkspedisi, $iKendaraan);
                    }

                    $iZona['toz_kdigr'] = $igr_code;
                    $iZona['toz_kode'] = 1;
                    $iZona['toz_nama'] = 'ZONA 1';
                    $iZona['toz_keterangan'] = 'DALAM KOTA';
                    $iZona['toz_kodeekspedisi'] = str_pad($data->kendaraan_id, 3, '0', STR_PAD_LEFT);
                    $iZona['toz_harga_a'] = $data->biaya_a;
                    $iZona['toz_kilo_a'] = $data->km_a;
                    $iZona['toz_harga_b'] = $data->biaya_b;
                    $iZona['toz_kilo_b'] = ($data->km_b == 0 ? null : $data->km_b);
                    $iZona['toz_harga_c'] = $data->biaya_c;
                    $iZona['toz_kilo_c'] = ($data->km_c == 0 ? null : $data->km_c);
                    $iZona['toz_kilo_max'] = ($data->km_max == 0 ? null : $data->km_max);
                    $iZona['toz_create_by'] = 'JOB';
                    $iZona['toz_create_dt'] = $data->created_at;
                    $iZona['toz_modify_by'] = strtoupper($data->modify_by);
                    $iZona['toz_modify_dt'] = $data->updated_at;
                    $iZona['toz_upload_dt'] = Carbon::today();
                    array_push($inputToZona, $iZona);
                };

                try {
                    DB::connection($con)->table('tbmaster_obi_ekspedisi')->insert($inputToEkspedisi);
                    DB::connection($con)->table('tbmaster_obi_zona')->insert($inputToZona);
                } catch (\Exception $e) {
                }
            } else {
                echo " - UDAH";
            }
        }
    }
    return "<br> DONE";
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Pembatalan PB di Tiap Cabang IGR
Route::get('tesBatalin', function () {
    $con = '';

    $arrIGR = array("01",
        "03",
        "04",
        "05",
        "06",
        "15",
        "16",
        "17",
        "18",
        "20",
        "21",
        "22",
        "25",
        "26",
        "27",
        "28",
        "31",
        "32",
        "33",
        "34",
        "35",
        "36",
        "37",
        "38",
        "39",
		"43",
        "44",
		"46",
		"47",
		"1A",
		"1B",
		"1C",
		"1D",
		"1E",
		"1F"
    );

    foreach ($arrIGR as $igr_code) {
        try {
            $con = config('ora_connection.'.$igr_code);

            $listPB = DB::connection($con)->table('tbtr_obi_h')
                ->where(function ($query) {
                    $query->whereNull('obi_recid')
                        ->orWhereIn('obi_recid', [1, 2, 3, 4, 7]);
                })
                ->whereIn('UPPER(obi_attribute2)', ['KLIKIGR', 'CORP'])
                ->where('obi_expireddt', '<=', Carbon::today())
                ->count();

            $jml = $listPB;

            if ($jml > 0) {
                //INSERT INTO TBHISTORY_OBI_BATAL
                $select = DB::connection($con)->table('tbtr_obi_h h')
                    ->join('tbtr_obi_d d', function ($join) {
                        $join->on('h.obi_notrans', '=', 'd.obi_notrans');
                        $join->on('h.obi_tgltrans', '=', 'd.obi_tgltrans');
                    })
                    ->whereIn('h.obi_recid', [2, 3, 4, 7])
                    ->whereIn('UPPER(h.obi_attribute2)', ['KLIKIGR', 'CORP'])
                    ->where('h.obi_expireddt', '<=', Carbon::today())
                    ->where('d.obi_qtyrealisasi', '>', 0)
                    ->select(array('h.obi_notrans', 'h.obi_tgltrans', 'd.obi_prdcd', 'd.obi_qtyorder', 'd.obi_qtyrealisasi'));

                $bindings = $select->getBindings();

                $insertQuery = 'INSERT INTO tbhistory_obi_batal(obi_notrans, obi_tgltrans, obi_prdcd, obi_qtyorder, obi_qtyrealisasi) '
                    . $select->toSql();

                DB::connection($con)->insert($insertQuery, $bindings);


                //UPDATE RECID TBTR_OBI_D
                DB::connection($con)->table('tbtr_obi_d')
                    ->where('obi_qtyrealisasi', '>', 0)
                    ->whereIn(DB::raw('(obi_notrans, obi_tgltrans)'), function ($query) {
                        $query->select('obi_notrans', 'obi_tgltrans')
                            ->from('tbtr_obi_h')
                            ->whereIn('obi_recid', [2, 3, 4, 7])
                            ->whereIn('UPPER(obi_attribute2)', ['KLIKIGR', 'CORP'])
                            ->where('obi_expireddt', '<=', Carbon::today());
                    })
                    ->update(['obi_recid' => '1']);


                //UPDATE RECID OBI_H
                DB::connection($con)->table('tbtr_obi_h')
                    ->where(function ($query) {
                        $query->whereNull('obi_recid')
                            ->orWhereIn('obi_recid', [1, 2, 3, 4, 7]);
                    })
                    ->whereIn('UPPER(obi_attribute2)', ['KLIKIGR', 'CORP'])
                    ->where('obi_expireddt', '<=', Carbon::today())
                    ->update(['obi_recid' => DB::raw('\'B\' || nvl(obi_recid, \'\')'),
                        'obi_alasanbtl' => 'Waktu Proses Lebih dari 3 Hari']);
                echo $igr_code . '-' . $con . ' : SUKSES! - ' . $jml . '<br>';
            } else {
                echo $igr_code . '-' . $con . ' : SUKSES! - 0 <br>';
            }
        } catch (\Exception $e) {
            echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
            continue;
        }
    }
    return "OK!";
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Pengiriman Data Ke Database Pengiriman Paket [Reynaldi]
Route::get('tesRey', 'UserController@sendToRey');
// ---------------------------------------------------------------------------------------------------------------------

// Tes Pengambilan Tanggal PB
Route::get('tesGetWaktuPB', function () {
    $arrIGR = array(
        "01",
        "03",
        "04",
        "05",
        "06",
        "15",
        "16",
        "17",
        "18",
        "20",
        "21",
        "22",
        "25",
        "26",
        "27",
        "28",
        "31",
        "32",
        "33",
        "34",
        "35",
        "36",
        "37",
        "38",
        "39",
		"43",
        "44",
		"46",
		"47"
    );

    foreach ($arrIGR as $igr_code) {
        $con = 'klikigr';

        try {
            $data = DB::connection($con)->table('transaction_headers AS h')
                ->join('payments AS p', function ($join) {
                    $join->on('h.kode_transaksi', '=', 'p.trx_header_id');
                })
                ->select(DB::raw(
                    'h.kode_cabang kodeigr, 
					 h.kode_transaksi trxid, 
					 h.no_pb nopb, 
					 p.amount amount, 
					 p.shipping_cost ship_cost, 
					 p.shipping_disc ship_disc, 
					 p.admin_fee, 
					 p.payment_amount pay_amt'
                ))
                ->where('h.kode_cabang', '=', $igr_code)
                ->whereRaw('date(h.tgl_transaksi) = date(\'2023-01-24\')')
                ->orderBy('h.kode_transaksi', 'ASC')
                ->get();
        } catch (\Exception $e) {
            return "$e";
        }

        if (count($data) > 0) {
            $iData = array();
            $insertData = array();

            try {
                $con = config('ora_connection.'.$igr_code);

                // DELETE KALAU ADA DATA
                try {
                    DB::connection($con)->table('temp_payments')->delete();
                } catch (\Exception $e) {
                    echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
                    continue;
                }

                foreach ($data as $d) {
                    $iData['kodeigr'] = $d->kodeigr;
                    $iData['trxid'] = $d->trxid;
					$iData['no_pb'] = $d->nopb;
					$iData['amount'] = $d->amount;
					$iData['ship_cost'] = $d->ship_cost;
					$iData['ship_disc'] = $d->ship_disc;
					$iData['admin_fee'] = $d->admin_fee;
					$iData['pay_amt'] = $d->pay_amt;

                    array_push($insertData, $iData);
                }

                DB::connection($con)->table('temp_payments')->insert($insertData);

                echo $igr_code . '-' . $con . ' : INSERT DATA -> ' . count($insertData) . '/' . count($data) . '<br>';
            } catch (\Exception $e) {
                echo $igr_code . '-' . $con . ' : ERROR -> ' . $e->getMessage() . '<br>';
                continue;
            }
        }
    }

    return "DONE !";
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes TMI Ivan !
Route::get('buatIvan', 'UserController@getTransIgr');
Route::get('otoPB', 'UserController@autoPB');

Route::get('ivanLogin', 'UserController@cobaLogin');

Route::get('ivan1','UserController@setPB');     // TmiPBAuto - UPDATE STATUS PB SETELAH DITERIMA OLEH CABANG
                                                // login_tmi_machine_api - set_result_pb 

Route::get('ivan2','UserController@setStatus'); // TmiStatus - UPDATE STATUS PB SELAMA DIPROSES
                                                // login_tmi_machine_api - get_pb_progress - update_status_order

Route::get('ivan3','UserController@setReal');   // TmiReal   - UPDATE QTY - HARGA REALISASI PB
                                                // login_tmi_machine_api - get_pb_after_sales - update_stock_order
// ---------------------------------------------------------------------------------------------------------------------

// ROUTE HENGKI
Route::post('api/getpoinfo', 'FakeController@getPOStatus');
// ---------------------------------------------------------------------------------------------------------------------

// Tes Update Tgl Struk Klik Indogrosir
Route::get('tesTglStruk', function () {
    $klikCon = 'klikigr';
    $kdCabangError = '';

    $expDate = Carbon::today()->subDays(30);
        try {
            $mySqlPB = DB::connection($klikCon)->table('transaction_headers')
                ->whereDate('tgl_transaksi', '>=', $expDate)
                ->whereIn('status_id', [6, 7, 8])
                ->whereRaw('tgl_struk IS NULL OR tgl_picking IS NULL')
                ->whereRaw('no_pb IS NOT NULL')
                ->orderBy('kode_cabang', 'asc')
                ->get();
        }
        catch (\Exception $e){
            return "$e";
        }


    if(count($mySqlPB) > 0) {
        foreach ($mySqlPB as $PB) {
            $con = '0';
            $idTrans = $PB->kode_transaksi;
            $igr_code = $PB->kode_cabang;

            $noPB = $PB->no_pb;
            $noPB = strtoupper($noPB);
            $noPB = str_replace('/WEB', '', $noPB);
            $noPB = str_replace('/APP', '', $noPB);

            if ($kdCabangError == $igr_code){
                continue;
            }

            $con = config('ora_connection.'.$igr_code);

            if ($con != '0') {
                try {
                    $oraPB = DB::connection($con)->table('tbtr_obi_h')
                        ->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $noPB. '%\')')
                        ->first();
                }
                catch (\Exception $e){
                    $kdCabangError = $igr_code;
                    continue;
                }

                if (!empty($oraPB)) {
                    try{
                        DB::connection($klikCon)->table('transaction_headers')
                            ->where('kode_transaksi', '=', $idTrans)
                            ->update([
                                'tgl_picking' => $oraPB->obi_sendpick,
                                'tgl_struk' => $oraPB->obi_tglstruk,
                                'tgl_draftstruk' => $oraPB->obi_draftstruk
                                ]);

                    }
                    catch (\Exception $e){
                        $kdCabangError = $igr_code;
                        continue;
                    }
                }
            }
        }
        return 'DONE';
    }
    else {
        return 'EMPTY';
    }
});
// ---------------------------------------------------------------------------------------------------------------------

// Tes Realisasi Struk
Route::get('tesRealisasiPromo', function () {
    $con = '';
    $klikCon = 'klikigr';

    $arrIGR = array(
        "01",
        "03",
        "04",
        "05",
        "06",
        "15",
        "16",
        "17",
        "18",
        "20",
        "21",
        "22",
        "25",
        "26",
        "27",
        "28",
        "31",
        "32",
        "33",
        "34",
        "35",
        "36",
        "37",
        "38",
        "39",
		"43",
		"44",
		"46",
		"47",
		"1A",
		"1B",
		"1C",
		"1D",
		"1E",
		"1F"
	);
 
    foreach ($arrIGR as $igr_code) {
        try {
            $con = config('ora_connection.'.$igr_code);
            
            $oraPROMO = DB::connection($con)->table('tbtr_obi_h')
                ->select(DB::raw('SUBSTR(obi_nopb, 1, INSTR(obi_nopb,\'/\') - 1) no_trans'), 
                         'kode_promo kode_promo', 
                         'id_tipe id_promo',
                         'tipe_promo tipe_promo',
                         'reward_nominal reward',
                         'prdcd plu')
                ->join('promo_klikigr', function ($join) {
                    $join->on('obi_kodeigr', '=', 'kode_igr');
                    $join->on('obi_kdmember', '=', 'kode_member');
                    $join->on('obi_nopb', '=', 'no_pb');
                    $join->on('obi_notrans', '=', 'no_trans');
                })
                ->whereRaw('UPPER(obi_recid) = \'6\'')
                // ->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $noPB. '%\') ')
                ->get();

            if (count($oraPROMO) != 0) {
                foreach ($oraPROMO as $promo) {
                    $idTrans = $promo->no_trans;
                    $kode_promo = $promo->kode_promo;
                    $id_promo = $promo->id_promo;
                    $tipe_promo = $promo->tipe_promo;
                    $reward = $promo->reward;
                    $plu = $promo->plu;
	            $idtipe = $promo->id_tipe;

                    if ($id_promo == '0') { 
                        DB::connection($klikCon)->table('transaction_promos')
                        ->where('kode_transaksi', '=', $idTrans)
                        ->where('promo_code', '=', $kode_promo)
                        // ->where('promo_type', '=', $tipe_promo)
                        ->where('type', '=', $idtipe)
                        ->where('promo_prdcd', '=', $plu)
                        ->update(['reward_realisasi' => $reward,
                                    'updated_at' => Carbon::now()
                                    ]);
                    } else {
                        DB::connection($klikCon)->table('transaction_promos')
                        ->where('kode_transaksi', '=', $idTrans)
                        ->where('promo_code', '=', $kode_promo)
                      //  ->where('promo_type', '=', $tipe_promo)
 			 ->where('type', '=', $idtipe)
                        ->update(['reward_realisasi' => $reward,
                                    'updated_at' => Carbon::now()
                                    ]);
                    }
                }
            }

            echo $igr_code . '-' . $con . ' : SUKSES!<br>';
        } catch (\Exception $e) {
            echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
            continue;
        }
    }
    return "OK!";
});
// ---------------------------------------------------------------------------------------------------------------------

// RUN QUERY ALL CABANG
Route::get('runQuery', function () {
    $con = '';

    $arrIGR = array(
        // IGR
		'01','03','04','05','06','15','16','17','18','20','21','22','25','26','27','28','31','32','33','34','35','36','37','38','39','43','44','46','47','50'
		// SPI
        // '1A','1B','1C','1D','1E','1G','1H','1I','1J','1K','1L','1M','1N','1O','1P','1Q','1R','1S','1T','1U','1V','1W','1Y','1Z','2A','2B','2C'
	);

    foreach ($arrIGR as $igr_code) {
        try {
            $con = config('ora_connection.'.$igr_code);
            $sql = "SELECT count(1) jml FROM tbmaster_faktur WHERE DATE(fkt_tglfaktur) >= '2025-02-01' AND fkt_nofaktur = ''";
			$sql = "SELECT vr_version jml FROM tbmaster_version WHERE vr_namaprogram = 'PB_IDM'";
			
            // $tes = DB::connection($con)->statement($sql);
            // echo $igr_code . '-' . $con . ' : SUKSES!<br>';

            $tes = DB::connection($con)->select(DB::raw($sql));
            if (count($tes)) {
                echo $igr_code . '-' . $con . ' : found ' . count($tes) . ' row(s)! version:' . $tes[0]->jml . ' <br>';
            }
			else {
				echo $igr_code . '-' . $con . ' : Data Not found ! <br>';
			}
			
			/*
			$url = '172.20.28.21:2130/sp-proses-monitoringdataigr';
			$postData["procedure"] = "sp_proses_sumsales";
			$postData["kodeigr"] = $igr_code;
			$postData["start-date"] = "01/08/2022";
			$postData["end-date"] = "01/08/2022";
			$postData["user"] = "pst";

			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
			curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 200);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 200);

			//execute post
			$result = curl_exec($ch);
			$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			
			echo $igr_code . ' - ' . $httpcode . "<br>" ;

			//close connection
			curl_close($ch);
			*/
			
			// delaying execution of the script for 2 seconds
			sleep(1);

        } catch (\Exception $e) {
            echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
            continue;
        }
    }
    return "DONE!";
});
// ---------------------------------------------------------------------------------------------------------------------

// Get Kode Customer Toko OMI
Route::post('get-member-OMI', 'UserController@getMemberOMI');
// ---------------------------------------------------------------------------------------------------------------------

// TES REALISASI DAN REFUND TMI VIA KLIK
Route::post('realKLIK', 'UserController@realKLIKNew'); // Update Realisasi ke DB Klik
Route::post('realSPI', 'UserController@realSPINew'); // Update Realisasi ke DB SPI
Route::post('refundKLIK', 'UserController@refundKLIKNew'); // Push Refund Ke DB KLIK
Route::post('refundSPI', 'UserController@refundSPINew'); // Push Refund Ke DB SPI