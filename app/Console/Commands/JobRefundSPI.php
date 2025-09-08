<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 24 Aug 2022
 * Time: 17:46 AM
 * Updated : 17 Oct 2023
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\EmailController;

class JobRefundSPI extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job:refundspi';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim Job Refund SPI';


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
        $klikCon = 'spi';
		$kdCabangError = '';
		$expDate = Carbon::today()->subDays(14);
		
		try {
            $strQuery = '';
            $strQuery .= ' SELECT DISTINCT ';
			$strQuery .= '        h.kode_transaksi kode_transaksi, ';
			$strQuery .= '        h.tgl_transaksi tgl_transaksi, ';
			$strQuery .= '        COALESCE(spi_kodeigr, h.kode_cabang) kode_cabang, ';
			$strQuery .= '        pb, COALESCE(realisasi,-1) realisasi, ';
			$strQuery .= '        h.no_pb no_pb, h.status_id status_id ';
			$strQuery .= ' FROM transaction_headers as h ';
			$strQuery .= ' JOIN ( ';
			$strQuery .= '   SELECT kode_transaksi, SUM(qty) as pb, sum(qty_realisasi) as realisasi ';
			$strQuery .= '   FROM transaction_details ';
			$strQuery .= '   GROUP BY kode_transaksi ';
			$strQuery .= ' ) as d ';
			$strQuery .= '   ON h.kode_transaksi = d.kode_transaksi ';
			$strQuery .= ' LEFT JOIN master_spi ';
			$strQuery .= '   ON h.kode_cabang = spi_kodespi ';
			$strQuery .= '  AND DATE(date_open) > DATE(h.tgl_transaksi) ';
			$strQuery .= ' WHERE year(h.tgl_transaksi) >= \'2023\' ';
			$strQuery .= '   AND date(h.tgl_transaksi) >= \''. $expDate . '\' ';
			$strQuery .= '   AND (  ';
			$strQuery .= '     (h.status_id IN (6,7,8) AND d.pb <> COALESCE(d.realisasi,-1)) ';
			$strQuery .= '     OR (h.status_id IN (9)) ';
			$strQuery .= '   )  ';
			$strQuery .= '   AND (SELECT payment_type_id FROM payments WHERE trx_header_id = h.kode_transaksi) <> 7 '; // TOP
			$strQuery .= '   AND (SELECT CASE WHEN payment_type_id = \'8\' AND poin_usage > 0 THEN 98 ELSE payment_type_id END FROM payments WHERE trx_header_id = h.kode_transaksi) <> 8 '; // COD
			$strQuery .= '   AND (SELECT MAX(flag_paid) FROM payments WHERE trx_header_id = h.kode_transaksi) = 1   '; // LUNAS
			$strQuery .= '   AND NOT EXISTS ( ';
			$strQuery .= '        SELECT r.trx_header_id ';
			$strQuery .= '        FROM refunds r ';
			$strQuery .= '        WHERE r.trx_header_id = h.kode_transaksi ';
			$strQuery .= '   ) ';
			$strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';
			
			$mySqlPB = DB::connection($klikCon)->select( DB::raw($strQuery));
		}
        catch (\Exception $e){
			$response['status'] = 'Error Get Data SPI';
            return $response;
        }
		
		if(count($mySqlPB) > 0) {
			
            foreach ($mySqlPB as $PB) {
                $con = '0';
                $idTrans = $PB->kode_transaksi;
                $igr_code = $PB->kode_cabang;
                $status = $PB->status_id;
				$qty_pb = $PB->pb;
				$qty_realisasi = $PB->realisasi;

                $noPB = $PB->no_pb;
				
				$noPB = strtoupper($noPB);
                $noPB = str_replace('/WEB', '', $noPB);
                $noPB = str_replace('/APP', '', $noPB);
                
                if ($kdCabangError == $igr_code){
                    continue;
                }

                $con = $this->getConnection($igr_code);

                if ($con != '0') {
					if($qty_realisasi == -1) {
						if($status == '9') {
							DB::connection($klikCon)->table('transaction_details')
								->where('kode_transaksi', '=', $idTrans)
								->whereNull('qty_realisasi')
								->update(['qty_realisasi' => 0,
										'margin' => 0,
										'dpp_amt' => 0,
										'ppn_amt' => 0,
										'updated_at' => Carbon::now()
										]);
						} else {
							//UPDATE REALISASI
							// $this->updateRealiasi($klikCon, $con, $idTrans, $noPB, $status);	
						}
					} 
					else {
						if($status == '9' || ($qty_pb != $qty_realisasi && $status != '9')) {
							try {
								// $urlRefund = env('URL_REFUND','-');
								$urlRefund = 'http://172.31.66.34/refund/';

								if ($urlRefund != '-') {
									$conORA = $this->getConnection($igr_code);
									
									$strQuery = '';
									$strQuery .= ' SELECT CASE WHEN total_struk > 0 ';
									$strQuery .= '         THEN ';
									$strQuery .= '          CASE WHEN MOD(total_pay - total_struk2, 10) = 5 ';
									$strQuery .= '           THEN ROUND(total_pay - total_struk2, 0) ';
									$strQuery .= '           ELSE ROUND(total_pay - total_struk2, -1) ';
									$strQuery .= '          END  ';
									$strQuery .= '         ELSE total_pay ';
									$strQuery .= '        END refund, ';
									$strQuery .= '        total_struk ';
									$strQuery .= ' FROM ( ';
									$strQuery .= '  SELECT total_pay, ';
									$strQuery .= '         CASE WHEN status = \'B\' ';
									$strQuery .= '          THEN 0 ';
									$strQuery .= '          ELSE ';
									$strQuery .= '           CASE WHEN (gross + dist_fee + admin_fee - cashback - kupon) < 0 ';
									$strQuery .= '            THEN 0 ';
									$strQuery .= '            ELSE ';
									$strQuery .= '             CASE WHEN MOD((gross + dist_fee + admin_fee - cashback - kupon), 10) = 5 ';
									$strQuery .= '              THEN ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ';
									$strQuery .= '              ELSE ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ';
									$strQuery .= '             END ';
									$strQuery .= '           END ';
									$strQuery .= '         END total_struk, ';
									$strQuery .= '         (gross + dist_fee + admin_fee - cashback - kupon) total_struk2 ';
									$strQuery .= '  FROM ( ';
									$strQuery .= '    SELECT ROUND((h.obi_realorder + h.obi_realppn), 0) gross, ';
									$strQuery .= '          COALESCE(h.obi_ekspedisi,0) dist_fee, ';
									$strQuery .= '          COALESCE(pay.admin_fee,0) admin_fee, ';
									$strQuery .= '          COALESCE(pro.cashback,0) cashback, ';
									$strQuery .= '          COALESCE(kpn.kupon,0) kupon, ';
									$strQuery .= '          COALESCE(pay.total,0) total_pay, ';
									$strQuery .= '          SUBSTR(h.obi_recid,1,1) status ';
									$strQuery .= '    FROM tbtr_obi_h h ';
									$strQuery .= '    LEFT JOIN ( ';
									$strQuery .= '      SELECT kode_igr, kode_member, no_pb, no_trans, SUM(admin_fee) admin_fee, SUM(total) total ';
									$strQuery .= '      FROM payment_klikigr ';
									$strQuery .= '      GROUP BY kode_igr, kode_member, no_pb, no_trans ';
									$strQuery .= '    ) pay ';
									$strQuery .= '    ON h.obi_kodeigr = pay.kode_igr ';
									$strQuery .= '    AND h.obi_kdmember = pay.kode_member ';
									$strQuery .= '    AND h.obi_nopb = pay.no_pb ';
									$strQuery .= '    AND h.obi_notrans = pay.no_trans ';
									$strQuery .= '    LEFT JOIN ( ';
									$strQuery .= '      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (COALESCE(cashback_real, 0)) cashback ';
									$strQuery .= '      FROM promo_klikigr ';
									$strQuery .= '      WHERE tipe_promo = \'CASHBACK\' ';
									$strQuery .= '      GROUP BY kode_igr, kode_member, no_pb, no_trans ';
									$strQuery .= '    ) pro ';
									$strQuery .= '    ON h.obi_kodeigr = pro.kode_igr ';
									$strQuery .= '    AND h.obi_kdmember = pro.kode_member ';
									$strQuery .= '    AND h.obi_nopb = pro.no_pb ';
									$strQuery .= '    AND h.obi_notrans = pro.no_trans ';
									$strQuery .= '    LEFT JOIN ( ';
									$strQuery .= '      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (nilai_kupon) kupon ';
									$strQuery .= '      FROM kupon_klikigr ';
									$strQuery .= '      GROUP BY kode_igr, kode_member, no_pb, no_trans ';
									$strQuery .= '    ) kpn ';
									$strQuery .= '    ON h.obi_kodeigr = kpn.kode_igr ';
									$strQuery .= '    AND h.obi_kdmember = kpn.kode_member ';
									$strQuery .= '    AND h.obi_nopb = kpn.no_pb ';
									$strQuery .= '    AND h.obi_notrans = kpn.no_trans ';
									$strQuery .= '    WHERE UPPER(h.obi_nopb) LIKE UPPER(\'%' . $noPB. '%\') ';
									$strQuery .= '    AND ( ';
									$strQuery .= '     (SUBSTR(h.obi_recid,1,1) = \'6\' AND COALESCE(h.obi_realorder,0) > 0) ';
									$strQuery .= '     OR SUBSTR(h.obi_recid,1,1) = \'B\' ';
									$strQuery .= '    ) ';
									$strQuery .= '  ) trans1 ';
									$strQuery .= ' ) trans2 ';
									
									$strQuery = "";
									$strQuery .= " SELECT CASE WHEN total_struk > 0 ";
									$strQuery .= "         THEN ";
									$strQuery .= "          CASE WHEN total_pay - total_struk < 0  ";
									$strQuery .= "           THEN 0 ";
									$strQuery .= "           ELSE  ";
									$strQuery .= "            CASE WHEN MOD(total_pay - total_struk, 10) = 5 ";
									$strQuery .= "             THEN ROUND(total_pay - total_struk, 0) ";
									$strQuery .= "             ELSE ROUND(total_pay - total_struk, -1) ";
									$strQuery .= "            END  ";
									$strQuery .= "          END   ";
									$strQuery .= "         ELSE total_pay ";
									$strQuery .= "        END refund, ";
									$strQuery .= "        total_struk ";
									$strQuery .= " FROM ( ";
									$strQuery .= "  SELECT CASE WHEN total_pay < 0 THEN 0 ELSE total_pay END total_pay, ";
									$strQuery .= "         CASE WHEN status = 'B' ";
									$strQuery .= "          THEN 0 ";
									$strQuery .= "          ELSE ";
									$strQuery .= "           CASE WHEN (gross + dist_fee + admin_fee - cashback - kupon) < 0 ";
									$strQuery .= "            THEN 0 ";
									$strQuery .= "            ELSE ";
									$strQuery .= "             CASE WHEN MOD((gross + dist_fee + admin_fee - cashback - kupon), 10) = 5 ";
									$strQuery .= "              THEN ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
									$strQuery .= "              ELSE ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
									$strQuery .= "             END ";
									$strQuery .= "           END ";
									$strQuery .= "         END total_struk, ";
									$strQuery .= "         (gross + dist_fee + admin_fee - cashback - kupon) total_struk2 ";
									$strQuery .= "  FROM ( ";
									$strQuery .= "    SELECT ROUND((h.obi_realorder + h.obi_realppn), 0) gross, ";
									$strQuery .= "          COALESCE(h.obi_ekspedisi,0) dist_fee, ";
									$strQuery .= "          COALESCE(pay.admin_fee,0) admin_fee, ";
									$strQuery .= "          COALESCE(pro.cashback,0) cashback, ";
									$strQuery .= "          COALESCE(kpn.kupon,0) kupon, ";
									$strQuery .= "          CASE WHEN COALESCE(pay.tipe_bayar,'-') = 'COD-POIN' ";
									$strQuery .= "            THEN COALESCE(pay.total,0) - COALESCE(pay.total_cod,0) ";
									$strQuery .= "            ELSE COALESCE(pay.total,0) ";
									$strQuery .= "          END total_pay, ";
									$strQuery .= "          pay.total_cod total_cod, ";
									$strQuery .= "          SUBSTR(h.obi_recid,1,1) status ";
									$strQuery .= "    FROM tbtr_obi_h h ";
									$strQuery .= "    LEFT JOIN ( ";
									$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM(admin_fee) admin_fee, SUM(total) total, ";
									$strQuery .= "             SUM(CASE WHEN tipe_bayar = 'COD' THEN total ELSE 0 END) total_cod, ";
									$strQuery .= "             LISTAGG(tipe_bayar,'-') WITHIN GROUP (ORDER BY tipe_bayar) tipe_bayar ";
									$strQuery .= "      FROM payment_klikigr ";
									$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
									$strQuery .= "    ) pay ";
									$strQuery .= "    ON h.obi_kodeigr = pay.kode_igr ";
									$strQuery .= "    AND h.obi_kdmember = pay.kode_member ";
									$strQuery .= "    AND h.obi_nopb = pay.no_pb ";
									$strQuery .= "    AND h.obi_notrans = pay.no_trans ";
									$strQuery .= "    LEFT JOIN ( ";
									$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (COALESCE(cashback_real, 0)) cashback ";
									$strQuery .= "      FROM promo_klikigr ";
									$strQuery .= "      WHERE tipe_promo = 'CASHBACK' ";
									$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
									$strQuery .= "    ) pro ";
									$strQuery .= "    ON h.obi_kodeigr = pro.kode_igr ";
									$strQuery .= "    AND h.obi_kdmember = pro.kode_member ";
									$strQuery .= "    AND h.obi_nopb = pro.no_pb ";
									$strQuery .= "    AND h.obi_notrans = pro.no_trans ";
									$strQuery .= "    LEFT JOIN ( ";
									$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (nilai_kupon) kupon ";
									$strQuery .= "      FROM kupon_klikigr ";
									$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
									$strQuery .= "    ) kpn ";
									$strQuery .= "    ON h.obi_kodeigr = kpn.kode_igr ";
									$strQuery .= "    AND h.obi_kdmember = kpn.kode_member ";
									$strQuery .= "    AND h.obi_nopb = kpn.no_pb ";
									$strQuery .= "    AND h.obi_notrans = kpn.no_trans ";
									$strQuery .= "    WHERE UPPER(h.obi_nopb) LIKE UPPER('%" . $noPB. "%') ";
									$strQuery .= "    AND ( ";
									$strQuery .= "     (SUBSTR(h.obi_recid,1,1) = '6' AND COALESCE(h.obi_realorder,0) > 0) ";
									$strQuery .= "     OR SUBSTR(h.obi_recid,1,1) = 'B' ";
									$strQuery .= "    ) ";
									$strQuery .= "  ) trans1 ";
									$strQuery .= " ) trans2 ";
									
									$dtPB = DB::connection($conORA)->select( DB::raw($strQuery));
									if (count($dtPB) > 0) {
										if ($dtPB[0]->refund > 100) {
											$url = $urlRefund . 'jobgetrefund';
											$param = '?kode=' . $idTrans . '&nominal_refund=' . $dtPB[0]->refund . '&nominal_struk=' . $dtPB[0]->total_struk;
											
											$url = $url . $param;                                                
											$ch = curl_init($url);
											curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
											curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
											curl_setopt($ch, CURLOPT_TIMEOUT, 10);
											curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
											curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
											curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

											//execute post
											try {
												$result = curl_exec($ch);
											}
											catch (\Exception $e){
												$result = $e->getMessages();
											}

											//close connection
											curl_close($ch);

											//Insert log_jobgetrefund
											DB::connection('api_igr')->table('log_jobgetrefund')
												->insert([
													'kodeigr' => $igr_code,
													'notrans' => $idTrans,
													'url' => 'JOB_SPI - ' . $urlRefund,
													'param' => $param,
													'response' => $result,
													'created_at' => Carbon::now()]);
										}
									}
								}
							}
							catch (\Exception $e) {
								$kdCabangError = $igr_code;
								continue;
							}
						}
					}
                }
            }
        }
		return "DONE";
    }
	
	public function updateRealiasi($klikCon, $con, $idTrans, $noPB, $status) {
        Try {
            $strQuery = '';
            $strQuery .= ' SELECT d.obi_prdcd prdcd, ';
            $strQuery .= '        COALESCE(d.obi_qtyrealisasi, jd1.trjd_quantity, jd2.trjd_quantity, 0) qty_real, ';
            $strQuery .= '        COALESCE(ROUND(COALESCE(jd1.trjd_unitprice,jd2.trjd_unitprice,0), 2) - COALESCE(jd1.trjd_discount,jd2.trjd_discount,0)/COALESCE(jd1.trjd_quantity,jd2.trjd_quantity,1), 0) unit_price, ';
            $strQuery .= '        COALESCE(ROUND(COALESCE(jd1.trjd_baseprice,jd2.trjd_baseprice,0), 2), 0) base_price, ';
            $strQuery .= '        COALESCE(prd_flagbkp1,\'N\') || COALESCE(prd_flagbkp2,\'N\') flagpkp, ';
            $strQuery .= '        COALESCE(d.obi_qtyrealisasi,0) qty_obi, ';
            $strQuery .= '        COALESCE(d.obi_hargasatuan,0) dpp_amt, ';
            $strQuery .= '        COALESCE(d.obi_ppn,0) ppn_amt, ';
            $strQuery .= '        COALESCE(prd_frac,1) frac, ';
			$strQuery .= '        1 + (COALESCE(prd_ppn,0)/100) ppnrate ';
            $strQuery .= '   FROM tbtr_obi_h h ';
            $strQuery .= '   JOIN tbtr_obi_d d ON h.obi_notrans = d.obi_notrans AND TRUNC(h.obi_tgltrans) = TRUNC(d.obi_tgltrans) ';
            $strQuery .= '   JOIN tbmaster_prodmast pr ON d.obi_prdcd = pr.prd_prdcd ';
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
            $strQuery .= ' WHERE UPPER(h.obi_nopb) LIKE UPPER(\'%' . $noPB. '%\') ';
			
            $oraPB = DB::connection($con)->select( DB::raw($strQuery));
			
        } catch (\Exception $e) {
			return false;
        }
		
        if (count($oraPB) > 0) {
            try {
                DB::beginTransaction();
				
				foreach ($oraPB as $PBreal) {
                    $plu = $PBreal->prdcd;
					$ppnrate = $PBreal->ppnrate;
                    
                    $realOBI = round($PBreal->qty_obi / $PBreal->frac);
					$frac = $PBreal->frac;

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
					if ($klikCon == 'spi') {
						DB::connection($klikCon)->table('transaction_details')
							->where('kode_transaksi', '=', $idTrans)
							->whereRaw("CONCAT(SUBSTR(plu,1,6),'0') = CONCAT(SUBSTR('" . $plu . "',1,6),'0')")
							->update(['qty_realisasi' => $real * $frac,
									'margin' => $margin,
									'dpp_amt' => $dpp_amt,
									'ppn_amt' => $ppn_amt,
									'updated_at' => Carbon::now()
									]);
					} else {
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

                DB::commit();

                return true;
            } catch (\Exception $e){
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


    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }
}