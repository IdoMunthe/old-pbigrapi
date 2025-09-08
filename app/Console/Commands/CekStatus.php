<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 1/3/2018
 * Time: 10:26 AM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\EmailController;

class CekStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cek:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cek Status, Untuk Update Barang dan Reminder Admin';


    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $klikCon = 'klikigr';
        $kdCabangError = '';

        $expDate = Carbon::today()->subDays(10);
		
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
            $strQuery .= ' WHERE date(h.tgl_transaksi) >= \'' . $expDate . '\' ';
            $strQuery .= ' AND ( ';
            $strQuery .= '      (h.status_id IN (1,2,3,4,5)) ';
			$strQuery .= '   OR (h.status_id IN (6,7,8,9) AND (d.qty_realisasi IS NULL OR d.dpp_amt IS NULL) AND (SELECT MAX(flag_paid) FROM payments WHERE trx_header_id = h.kode_transaksi) = 1) ';
			$strQuery .= '   OR (h.status_id IN (6,7,8) AND (h.tgl_struk IS NULL OR h.tgl_draftstruk IS NULL OR h.tgl_scanning IS NULL)) ';
			$strQuery .= '   OR (h.status_id IN (8) AND (SELECT SUM(COALESCE(ds.qty_realisasi,0)) FROM transaction_details ds WHERE ds.kode_transaksi = h.kode_transaksi) = 0) ';
			$strQuery .= '   OR (h.status_id IN (8) AND h.tgl_serahterima = \'0000-00-00 00:00:00\') ';
			// $strQuery .= '   OR (h.status_id IN (8) AND h.tgl_serahterima IS NULL) ';
			$strQuery .= '   OR (h.status_id IN (8) AND h.tgl_serahterima2 = \'0000-00-00 00:00:00\') ';
			// $strQuery .= '   OR (h.status_id IN (6,7) AND (SELECT payment_type_id FROM payments WHERE trx_header_id = h.kode_transaksi) = 8) ';
            // $strQuery .= '   OR (h.status_id IN (6) AND (SELECT shipping_id FROM payments WHERE trx_header_id = h.kode_transaksi) = 1) ';
            $strQuery .= ' ) ';
			// $strQuery .= ' AND h.kode_cabang = \'27\' ';
			$strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';

            $mySqlPB = DB::connection($klikCon)->select(DB::raw($strQuery));
        }
        catch (\Exception $e){
			echo ($e->getMessage());
            return "$e";
        }

        if(count($mySqlPB) > 0) {
			echo "Update " . count($mySqlPB);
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
                $noPB2 = strtoupper($noPB);
                $noPB = str_replace('/WEB', '', $noPB);
                $noPB = str_replace('/APP', '', $noPB);
                
                $keterangan = '';
                $ketAmbil = '';

                if ($kdCabangError == $igr_code){
                    continue;
                }

                $con = $this->getConnection($igr_code);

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
							->whereRaw('UPPER(obi_nopb) NOT LIKE UPPER(\'%SPI%\') ')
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
						
						$flagCOD = 0;
						if ($oraPB->obi_tipebayar == 'COD') {
							$flagCOD = 1;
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
								if ($flagCOD > 0) {
									$newStatus = '6'; 
									$keterangan = 'Pesanan Siap ' . $ketAmbil; 
								}
                                break;    // -> '5'
                            case '6' :                      // Selesai Struk
                                $newStatus = '6'; 
                                $keterangan = 'Pesanan Siap ' . $ketAmbil; 
								if ($flagCOD > 0) {
									if ($oraPB->obi_freeongkir != 'T') {
										$newStatus = '8'; 
										$keterangan = 'Pesanan Diterima oleh Customer'; 
									}
								}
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

                        if (strpos($noPB2, 'APP') !== false) {
                            if ($newStatus == '4' || $newStatus == '5') {
                                $newStatus = '3';
                            }
                        }
						
						// UPDATE REALISASI, DPP dan PPN
						if ($newStatus == '6' || $newStatus == '7' || $newStatus == '8' || $newStatus == '9') {
							// $sukses = $this->updateRealiasi($klikCon, $con, $idTrans, $noPB, $newStatus);
						}
						
						if ($status != $newStatus) {
                        	$sukses = true;
                            if ($sukses) {
                                try {
                                    if ($status == '7' || $status == '8') {
                                        if ($newStatus != '9') {
											$newStatus = $status;
										}
                                    }

                                    DB::beginTransaction();
									
									if ($newStatus == '9') {
										DB::connection($klikCon)->table('transaction_headers')
											->where('kode_transaksi', '=', $idTrans)
											->update(['status_id' => $newStatus]);
									} else {
										DB::connection($klikCon)->table('transaction_headers')
											->where('kode_transaksi', '=', $idTrans)
											->whereRaw('status_id <> \'8\' ')
											->update(['status_id' => $newStatus]);
									}
									
                                    DB::connection($klikCon)->table('transaction_headers')
                                        ->where('kode_transaksi', '=', $idTrans)
										->update([
											'shipping_fee' => $oraPB->obi_ekspedisi,
                                            'tgl_sendjalur' => $oraPB->obi_sendpick,
											'tgl_picking' => $oraPB->obi_selesaipick, 
											'tgl_scanning' => $oraPB->obi_selesaiscan,
											'tgl_draftstruk' => $oraPB->obi_draftstruk,
											'tgl_struk' => $oraPB->obi_tglstruk,
									        'updated_at' => Carbon::now()]);
											
									if ($status == '7' || $status == '8') {										
										$dataSerahTerima = DB::connection($con)->table('tbtr_serahterima_ipp')
											->where('sti_noorder', '=', $idTrans)
											->where('sti_tipeproses', '=', DB::raw("'PICKUP'"))
											->first();

										if (!empty($dataSerahTerima)) {
											DB::connection($klikCon)->table('transaction_headers')
												->where('kode_transaksi', '=', $idTrans)
												->update(['tgl_serahterima' => $dataSerahTerima->sti_tglserahterima]);
										} else {
											DB::connection($klikCon)->table('transaction_headers')
												->where('kode_transaksi', '=', $idTrans)
												->update(['tgl_serahterima' => null]);
										}
										
										if ($oraPB->obi_trxidnew != '') {
											$dataSerahTerima = DB::connection($con)->table('tbtr_serahterima_ipp')
												->where('sti_noorder', '=', $oraPB->obi_trxidnew)
												->where('sti_tipeproses', '=', DB::raw("'PICKUP'"))
												->first();

											if (!empty($dataSerahTerima)) {
												DB::connection($klikCon)->table('transaction_headers')
													->where('kode_transaksi', '=', $idTrans)
													->update(['tgl_serahterima2' => $dataSerahTerima->sti_tglserahterima]);
											} else {
												DB::connection($klikCon)->table('transaction_headers')
													->where('kode_transaksi', '=', $idTrans)
													->update(['tgl_serahterima2' => null]);
											}
										}
									}

                                    if ($status != $newStatus) {
										DB::connection($klikCon)->table('log_status_order')
											->insert(['kode_cabang' => $igr_code,
												'kode_trans' => $idTrans,
												'status_sblm' => $status,
												'status' => $newStatus,
												'keterangan' => $keterangan,
												'created_at' => Carbon::now()]);
									}

                                    DB::commit();
                                }
                                catch (\Exception $e){
                                    $kdCabangError = $igr_code;
                                    DB::rollBack();
                                    continue;
                                }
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
    }

    public function updateRealiasi($klikCon, $con, $idTrans, $noPB, $status) {
        Try {
            $strQuery = '';
            $strQuery .= ' SELECT d.obi_prdcd prdcd, ';
            $strQuery .= '        COALESCE(d.obi_qtyrealisasi,0) qty_real, ';
            $strQuery .= '        COALESCE(ROUND(COALESCE(jd1.trjd_unitprice,jd2.trjd_unitprice,0), 2) - COALESCE(jd1.trjd_discount,jd2.trjd_discount,0)/COALESCE(jd1.trjd_quantity,jd2.trjd_quantity,1), 0) unit_price, ';
            $strQuery .= '        COALESCE(ROUND(COALESCE(jd1.trjd_baseprice,jd2.trjd_baseprice,0), 2), 0) base_price, ';
            $strQuery .= '        COALESCE(prd_flagbkp1,\'N\') || COALESCE(prd_flagbkp2,\'N\') flagpkp, ';
            $strQuery .= '        COALESCE(d.obi_qtyrealisasi,0) qty_obi, ';
            $strQuery .= '        COALESCE(d.obi_hargasatuan,0) dpp_amt, ';
            $strQuery .= '        COALESCE(d.obi_ppn,0) ppn_amt, ';
            $strQuery .= '        COALESCE(prd_frac,1) frac, ';
			$strQuery .= '        1 + (COALESCE(prd_ppn,0)/100) ppnrate, ';
			$strQuery .= '        COALESCE(sat_gram,1) / COALESCE(sat_pcs,1) konversi ';
            $strQuery .= '   FROM tbtr_obi_h h ';
            $strQuery .= '   JOIN tbtr_obi_d d ON h.obi_notrans = d.obi_notrans AND TRUNC(h.obi_tgltrans) = TRUNC(d.obi_tgltrans) ';
            $strQuery .= '   JOIN tbmaster_prodmast pr ON d.obi_prdcd = pr.prd_prdcd ';
			$strQuery .= '   LEFT JOIN konversi_item_klikigr ki ON SUBSTR(d.obi_prdcd,1,6) || \'0\' = ki.pluigr ';
            $strQuery .= '   LEFT JOIN tbtr_jualdetail jd1 ';
            $strQuery .= '     ON h.obi_nostruk = jd1.trjd_transactionno ';
            $strQuery .= '    AND TRUNC(h.obi_tglstruk) = TRUNC(jd1.trjd_transactiondate) ';
            $strQuery .= '    AND h.obi_kdmember = jd1.trjd_cus_kodemember ';
            $strQuery .= '    AND h.obi_kdstation = jd1.trjd_cashierstation ';
            $strQuery .= '    AND d.obi_prdcd = jd1.trjd_prdcd ';
            $strQuery .= '    AND h.obi_tipe = jd1.trjd_transactiontype ';
            $strQuery .= '   LEFT JOIN tbtr_jualdetail_interface jd2 ';
            $strQuery .= '     ON h.obi_nostruk = jd2.trjd_transactionno ';
            $strQuery .= '    AND TRUNC(h.obi_tglstruk) = TRUNC(jd2.trjd_transactiondate) ';
            $strQuery .= '    AND h.obi_kdmember = jd2.trjd_cus_kodemember ';
            $strQuery .= '    AND h.obi_kdstation = jd2.trjd_cashierstation ';
            $strQuery .= '    AND d.obi_prdcd = jd2.trjd_prdcd ';
            $strQuery .= '    AND h.obi_tipe = jd2.trjd_transactiontype ';
            $strQuery .= ' WHERE UPPER(h.obi_nopb) LIKE UPPER(\'%' . $idTrans. '%\') ';
			$strQuery .= '   AND UPPER(h.obi_nopb) NOT LIKE UPPER(\'%SPI%\') ';
			
            $oraPB = DB::connection($con)->select( DB::raw($strQuery));
			
			$oraPROMO = DB::connection($con)->table('tbtr_obi_h')
			->select(DB::raw('SUBSTR(obi_nopb, 1, INSTR(obi_nopb,\'/\') - 1) no_trans'), 
					'kode_promo kode_promo', 
					'id_tipe id_promo',
					'tipe_promo tipe_promo',
					DB::raw('COALESCE(cashback_real, 0) reward'), 
					'prdcd plu')
			->join('promo_klikigr', function ($join) {
				$join->on('obi_kodeigr', '=', 'kode_igr');
				$join->on('obi_kdmember', '=', 'kode_member');
				$join->on('obi_nopb', '=', 'no_pb');
				$join->on('obi_notrans', '=', 'no_trans');
			})
			->whereRaw('UPPER(obi_recid) = \'6\'')
			->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $idTrans. '%\') ')
			->whereRaw('UPPER(obi_nopb) NOT LIKE UPPER(\'%SPI%\') ')
			->get();

        } catch (\Exception $e) {
            return false;
        }
		
        if (count($oraPB) != 0) {
            try {
                DB::beginTransaction();

                foreach ($oraPB as $PBreal) {
                    $plu = $PBreal->prdcd;
					$ppnrate = $PBreal->ppnrate;
                    $frac = $PBreal->frac;
					
                    if ($frac == 1000) {
						$realOBI = $PBreal->qty_obi;
					} else {
						$realOBI = round($PBreal->qty_obi / $frac);
					}
					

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
					
					// KALAU ITEM KG
					if ($PBreal->konversi > 1) {
						$uprice = round($uprice * $PBreal->konversi / $frac,2);
						$base = round($base * $PBreal->konversi / $frac,2);
					}
					
                    if ($PBreal->flagpkp == 'YY') {
                        if ($real > 0 ) {
                            $margin = $uprice - round($base * $ppnrate, 2);
                        } else {
                            $margin = 0;
                        } 
						$upriceLama = $uprice;
                        $uprice = round($uprice / $ppnrate, 2);
                        $dpp_amt = $uprice;
                        $ppn_amt = $upriceLama - $dpp_amt;
                        
                    } else {
                        if ($real > 0 ) {
                            $margin = $uprice - $base;
                        } else {
                            $margin = 0;
                        }
                        $dpp_amt = $uprice;
                        $ppn_amt = 0;
                    }
					
					if ($status == '9') {
						$real = 0;
						$margin = 0;
					}
					
					if ($real == 0) {
						$margin = 0;
					}
					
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
				
				DB::connection($klikCon)->table('transaction_details')
					->where('kode_transaksi', '=', $idTrans)
					->whereNull('qty_realisasi')
					->update(['qty_realisasi' => 0,
							'margin' => 0,
							'dpp_amt' => 0,
							'ppn_amt' => 0,
							'updated_at' => Carbon::now()
							]);

                if (count($oraPROMO) != 0) {
                    foreach ($oraPROMO as $promo) {
                        $kode_promo = $promo->kode_promo;
                        $id_promo = $promo->id_promo;
                        $tipe_promo = $promo->tipe_promo;
                        if ($status == '9') {
							$reward = 0;
						} else {
							$reward = $promo->reward;	
						}
                        $plu = $promo->plu;

                        if ($id_promo == '0') {
                            DB::connection($klikCon)->table('transaction_promos')
                            ->where('kode_transaksi', '=', $idTrans)
                            ->where('promo_code', '=', $kode_promo)
                            ->where('promo_type', '=', $tipe_promo)
                            ->where('promo_prdcd', '=', $plu)
                            ->update(['reward_realisasi' => $reward,
                                    'updated_at' => Carbon::now()
                                    ]);
                        } else {
                            DB::connection($klikCon)->table('transaction_promos')
                            ->where('kode_transaksi', '=', $idTrans)
                            ->where('promo_code', '=', $kode_promo)
                            ->where('promo_type', '=', $tipe_promo)
                            ->update(['reward_realisasi' => $reward,
                                    'updated_at' => Carbon::now()
                                    ]);
                        }
                    }
                }

                DB::commit();

                return true;
            } catch (\Exception $e){
                // echo $e->getMessage();
                DB::rollback();
                return false;
            }
        }
        else {
			DB::connection($klikCon)->table('transaction_details')
				->where('kode_transaksi', '=', $idTrans)
				->whereNull('qty_realisasi')
				->update(['qty_realisasi' => 0,
						'margin' => 0,
						'dpp_amt' => 0,
						'ppn_amt' => 0,
						'updated_at' => Carbon::now()
						]);
            return true;
        }
    }

    public function insertLogs($request, $fungsi, $resp){
        $InputToLog = array();
        $iLogs = array();
        $iLogs['ip_client'] = '172.31.1.32';
        $iLogs['ip_server'] = '172.31.1.32';
        $iLogs['function'] = $fungsi;
        $iLogs['url'] = '$request';
        $iLogs['method'] =  'JOB';
        $iLogs['response'] = $resp;
        $iLogs['parameter'] = 'UPDATE STATUS';
        $iLogs['create_dt'] = Carbon::now();
        $iLogs['create_by'] = 'API';


        array_push($InputToLog, $iLogs);

        DB::connection('api_igr')->table('logs_aldoapi')->insert($InputToLog);
    }

    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }
}
