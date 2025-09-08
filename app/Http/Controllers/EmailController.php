<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EmailController extends Controller
{
    // 1. Email Pembayaran Pesanan Konsumen (Setelah Draft Struk)
    public static function emailDraftStruk($nomorPB){
       $con = 'klikigr';
        $noPB = $nomorPB;
        try {
            $pemesan = DB::connection($con)->table('transaction_downloads AS d')
                        ->select('d.kode_cabang', 'm.email', 'm.nama', 'h.tgl_transaksi')
                        ->join('transaction_headers AS h', function($join){
                            $join->on('h.kode_transaksi', '=', 'd.kode_transaksi');
                        })
                        ->join('members AS m', function($join){
                            $join->on('h.userid', '=', 'm.id');
                        })
                        ->where('d.nama_file', 'LIKE', '%' . $noPB . '%')
                        ->first();

            if (count($pemesan) == 0) {
                self::insertLogs($nomorPB, 'emailDraft', 'GAGAL! NO PB Tidak ada di Database Klik.');
                return "NO PB Tidak ada di Database Klik.";
            }

            $kdCabang = $pemesan->kode_cabang;
            $emailPemesan = $pemesan->email;
            $namaPemesan = ucfirst(strtolower($pemesan->nama));
            $tanggalTransaksi = Carbon::parse($pemesan->tgl_transaksi)->formatLocalized('%d %B %Y');//date('l, d F Y ', strtotime($pemesan->tgl_transaksi)). ' 15.00 WIB';
            $tanggalNow = Carbon::today()->addDay()->formatLocalized('%d %B %Y');

            $admin = DB::connection($con)->table('users_admin AS a')
                        ->select('a.email', 'a.name', 'c.nama_cabang', 'ba.nomor_rekening')
                        ->join('cabangs AS c', function($join){
                            $join->on('a.branch_code', '=', 'c.kode_cabang');
                        })
                        ->join('bank_accounts AS ba', function($join){
                            $join->on('a.branch_code', '=', 'ba.kode_cabang');
                        })
                        ->where('a.branch_code', '=', $kdCabang)
                        ->where('a.role', '=', '2')
                        ->orderBy('a.created_at', 'DESC')
                        ->first();

            $emailAdmin = $admin->email;
            $namaAdmin = ucfirst(strtolower($admin->name));
            $namaCabang = ucfirst(strtolower($admin->nama_cabang));
            $noRekCabang = $admin->nomor_rekening;

            $con = self::getConnection($kdCabang);
            $tmpNoPB = str_replace('-', '/', $noPB);

            $trans = DB::connection($con)->table('tbtr_obi_h')
                        ->select('obi_nopb', 'obi_realorder', 'obi_realppn', 'obi_realdiskon', 'obi_ekspedisi')
                        ->where('obi_nopb', 'LIKE', $tmpNoPB)
                        ->first();

            if (count($trans) == 0) {
                self::insertLogs($nomorPB, 'emailDraft', 'GAGAL! Data Transaksi Tidak Ditemukan di Database Oracle.');
                return "Data Transaksi Tidak Ditemukan di Database Oracle.";
            }

            $totalTransaksi = ($trans->obi_realorder + $trans->obi_realppn) - $trans->obi_realdiskon;
            $totalTransaksiFix = number_format($totalTransaksi,0,',','.');

            $biayaKirim = $trans->obi_ekspedisi;
            $biayaKirimFix = number_format($biayaKirim,0,',','.');

            $totalBiaya = $totalTransaksi + $biayaKirim;
            $totalBiayaFix = number_format($totalBiaya,0,',','.');

            self::makeDraftStruk($tmpNoPB, $con, $kdCabang);

            $pathStruk = 'http://172.31.1.32/aldoapi/storage/app/' . $kdCabang . '/DRAFTSTRUK_' . substr($tmpNoPB, 0, 6) . '.TXT';
            $pathStruk = '/u01/htdocs/aldoapi/storage/app/' . $kdCabang . '/DRAFTSTRUK_' . substr($tmpNoPB, 0, 6) . '.TXT';

            //DATA
            $data = array();
            $data['noPB'] = substr($noPB,0 , 6);
            $data['namaPemesan'] = $namaPemesan;
            $data['emailPemesan'] = $emailPemesan;
            $data['tanggalTransaksi'] = $tanggalTransaksi;
            $data['tanggalNow'] = $tanggalNow;
            $data['totalTransaksi'] = $totalTransaksiFix;
            $data['biayaKirim'] = $biayaKirimFix;
            $data['totalBiaya'] = $totalBiayaFix;
            $data['nomorRekening'] = $noRekCabang;
            $data['namaAdmin'] = $namaAdmin;
            $data['namaCabang'] = $namaCabang;
            $data['emailAdmin'] = $emailAdmin;
            $data['pathDraftStruk'] = $pathStruk;

            //send email
            Mail::queue('email.draftstrukNew', $data, function ($message) use ($data) {
                $message->from(env('MAIL_FROM'), env('MAIL_NAME'));
                $message->to($data['emailPemesan'], $data['namaPemesan'])->subject('Konfimasi Pembayaran Telah Diterima');
                $message->bcc('cs.klik@indogrosir.co.id','CS KlikIndogrosir');
                $message->bcc($data['emailAdmin'],$data['namaAdmin']);
                $message->bcc('roynaldo@indomaret.co.id','Michael Roynaldo');
                $message->attach($data['pathDraftStruk']);
            });

            $InputToLog = array();
            $iLogs = array();
            $iLogs['kode_cabang'] = $kdCabang;
            $iLogs['no_pb'] = $noPB;
            $iLogs['model'] = 'DRAFTSTRUK';
            $iLogs['email_to'] = $data['emailPemesan'];
            $iLogs['email_admin'] = $data['emailAdmin'];
            $iLogs['date'] = Carbon::now();
            array_push($InputToLog, $iLogs);
            DB::connection('api_igr')->table('logs_emails')->insert($InputToLog);

            return 'DONE!';
            //echo view('email/draftstrukNew')->with($data);
        }
        catch(\Exception $e){
            DB::beginTransaction();
            echo $e->getMessage();
            self::insertLogs($nomorPB, 'emailDraft', 'GAGAL! ' . $e->getMessage());
            DB::commit();

            return $e->getMessage();
        }
    }

    // 2. Email Pembayaran Sudah Diterima (Setelah Konfirmasi Pembayaran)
    public static function emailKonfirmasiPembayaran($nomorPB){
        $con = 'klikigr';
        $noPB = $nomorPB;

        try {
            $pemesan = DB::connection($con)->table('transaction_downloads AS d')
                        ->select('m.email', 'm.nama', 'd.kode_cabang')
                        ->join('transaction_headers AS h', function($join){
                            $join->on('h.kode_transaksi', '=', 'd.kode_transaksi');
                        })
                        ->join('members AS m', function($join){
                            $join->on('h.userid', '=', 'm.id');
                        })
                        ->where('d.nama_file', 'LIKE', '%' . $noPB . '%')
                        ->first();

            if (count($pemesan) == 0) {
                selft::insertLogs($nomorPB, 'emailKonfirmasi', 'GAGAL! NO PB Tidak ada di Database Klik.');
                return "NO PB Tidak ada di Database Klik.";
            }

            $emailPemesan = $pemesan->email;
            $namaPemesan = ucfirst(strtolower($pemesan->nama));
            $kdCabang = $pemesan->kode_cabang;

            $admin = DB::connection($con)->table('users_admin')
                ->select('email', 'name')
                ->where('branch_code', '=', $kdCabang)
                ->where('role', '=', '2')
                ->orderBy('created_at', 'DESC')
                ->first();

            $emailAdmin = $admin->email;
            $namaAdmin = ucfirst(strtolower($admin->name));

            $data = array();
            $data['noPB'] = substr($noPB,0 , 6);
            $data['namaPemesan'] = $namaPemesan;
            $data['emailPemesan'] = $emailPemesan;
            $data['namaAdmin'] = $namaAdmin;
            $data['emailAdmin'] = $emailAdmin;

            $tmpNoPB = str_replace('-', '/', $noPB);
            self::makeDraftStruk($tmpNoPB, self::getConnection($kdCabang), $kdCabang);

            $pathStruk = 'http://172.31.1.32/aldoapi/storage/app/' . $kdCabang . '/DRAFTSTRUK_' . substr($tmpNoPB, 0, 6) . '.TXT';
            $pathStruk = '/u01/htdocs/aldoapi/storage/app/' . $kdCabang . '/DRAFTSTRUK_' . substr($tmpNoPB, 0, 6) . '.TXT';
            $data['pathDraftStruk'] = $pathStruk;

            //send email
            Mail::queue('email.konfirmasi', $data, function ($message) use ($data) {
                $message->from(env('MAIL_FROM'), env('MAIL_NAME'));
                $message->to($data['emailPemesan'], $data['namaPemesan'])->subject('Konfimasi Pembayaran Telah Diterima');
                $message->bcc('cs.klik@indogrosir.co.id','CS KlikIndogrosir');
                $message->bcc($data['emailAdmin'],$data['namaAdmin']);
                $message->bcc('roynaldo@indomaret.co.id','Michael Roynaldo');
                $message->attach($data['pathDraftStruk']);
            });

            $InputToLog = array();
            $iLogs = array();
            $iLogs['kode_cabang'] = $kdCabang;
            $iLogs['no_pb'] = $noPB;
            $iLogs['model'] = 'KONFIRMASI PEMBAYARAN';
            $iLogs['email_to'] = $data['emailPemesan'];
            $iLogs['email_admin'] = $data['emailAdmin'];
            $iLogs['date'] = Carbon::now();
            array_push($InputToLog, $iLogs);
            DB::connection('api_igr')->table('logs_emails')->insert($InputToLog);

            return 'DONE!';
            //echo view('email/konfirmasi')->with($data);
        }
        catch(\Exception $e){
            DB::beginTransaction();
            self::insertLogs($nomorPB, 'emailKonfirmasi', 'GAGAL! ' . $e->getMessage());
            DB::commit();

            return $e->getMessage();
        }
    }

    // 3. Email Pesanan Siap dikirim
    public static function emailDiKirim($nomorPB) {
        $con = 'klikigr';
        $noPB = $nomorPB;
        try {
            $pemesan = DB::connection($con)->table('transaction_downloads AS d')
                ->select('d.kode_cabang', 'c.nama_cabang', 'm.email', 'm.nama')
                ->join('transaction_headers AS h', function($join){
                    $join->on('h.kode_transaksi', '=', 'd.kode_transaksi');
                })
                ->join('members AS m', function($join){
                    $join->on('h.userid', '=', 'm.id');
                })
                ->join('cabangs AS c', function($join){
                    $join->on('d.kode_cabang', '=', 'c.kode_cabang');
                })
                ->where('d.nama_file', 'LIKE', '%' . $noPB . '%')
                ->first();

            if (count($pemesan) == 0) {
                self::insertLogs($nomorPB, 'emailStruk', 'GAGAL! NO PB Tidak ada di Database Klik.');
                return "NO PB Tidak ada di Database Klik.";
            }

            $kdCabang = $pemesan->kode_cabang;
            $namaCabang = ucfirst(strtolower($pemesan->nama_cabang));
            $emailPemesan = $pemesan->email;
            $namaPemesan = ucfirst(strtolower($pemesan->nama));
            $tglPengiriman = Carbon::today()->format('d F Y');

            $admin = DB::connection($con)->table('users_admin')
                ->select('email', 'name')
                ->where('branch_code', '=', $kdCabang)
                ->where('role', '=', '2')
                ->orderBy('created_at', 'DESC')
                ->first();

            $emailAdmin = $admin->email;
            $namaAdmin = ucfirst(strtolower($admin->name));

            $con = self::getConnection($kdCabang);
            $tmpNoPB = str_replace('-', '/', $noPB);

            $trans = DB::connection($con)->table('tbtr_obi_h')
                ->select('obi_nopb', 'obi_tgltrans', 'obi_nostruk')
                ->where('obi_nopb', 'LIKE', $tmpNoPB)
                ->whereNotNull('obi_nostruk')
                ->first();

            if (count($trans) == 0) {
                self::insertLogs($nomorPB, 'emailStruk', 'GAGAL! Data Transaksi Tidak Ditemukan di Database Oracle.');
                return "Data Transaksi Tidak Ditemukan di Database Oracle.";
            }

            $noSJ = 'SJ-' . date('d/m/Y', strtotime($trans->obi_tgltrans)) . '-' . $trans->obi_nostruk;

            $data = array();
            $data['noPB'] = substr($noPB,0 , 6);
            $data['namaPemesan'] = $namaPemesan;
            $data['emailPemesan'] = $emailPemesan;
            $data['namaCabang'] = $namaCabang;
            $data['tanggalPengiriman'] = $tglPengiriman;
            $data['nomorSJ'] = $noSJ;
            $data['namaAdmin'] = $namaAdmin;
            $data['emailAdmin'] = $emailAdmin;

            //send email
            Mail::queue('email.struk', $data, function ($message) use ($data) {
                $message->from(env('MAIL_FROM'), env('MAIL_NAME'));
                $message->to($data['emailPemesan'], $data['namaPemesan'])->subject('Konfimasi Pesanan Siap Dikirim');
                $message->bcc('cs.klik@indogrosir.co.id','CS KlikIndogrosir');
                $message->bcc($data['emailAdmin'],$data['namaAdmin']);
                $message->bcc('roynaldo@indomaret.co.id','Michael Roynaldo');
            });

            $InputToLog = array();
            $iLogs = array();
            $iLogs['kode_cabang'] = $kdCabang;
            $iLogs['no_pb'] = $noPB;
            $iLogs['model'] = 'STRUK';
            $iLogs['email_to'] = $data['emailPemesan'];
            $iLogs['email_admin'] = $data['emailAdmin'];
            $iLogs['date'] = Carbon::now();
            array_push($InputToLog, $iLogs);
            DB::connection('api_igr')->table('logs_emails')->insert($InputToLog);

            return 'DONE!';
            //echo view('email/struk')->with($data);
        }
        catch(\Exception $e){
            DB::beginTransaction();
            self::insertLogs($nomorPB, 'emailKonfirmasiPembayaran', 'GAGAL! ' . $e->getMessage());
            DB::commit();

            return $e->getMessage();
        }
    }

    //Buat Draft Struk
    public static function makeDraftStruk($noPB, $con, $kdCabang){
        $trans = DB::connection($con)->table('tbtr_obi_h h')
            ->selectRaw("OBI_TGLPB ,OBI_NOPB, OBI_KDMEMBER, OBI_PRDCD, PRD_DESKRIPSIPENDEK,
                       h.obi_notrans, h.obi_tgltrans, 
                       OBI_REALORDER, OBI_REALPPN, OBI_REALDISKON, OBI_EKSPEDISI, 
                       OBI_QTYREALISASI, OBI_HARGASATUAN, OBI_PPN, OBI_DISKON,
                       OBI_NOSTRUK, OBI_TGLSTRUK, OBI_KDSTATION, CUS_KODEMEMBER, 
                       h.OBI_CREATEBY, NVL(h.obi_nopo,'-') nopo,  
                       h.obi_realcashback REALCASHBACK, d.obi_kd_promosi kdpromo, 
                       d.obi_cashback nominal_csb, PRD_FRAC, cus_flagkredit"
            )
            ->join('tbtr_obi_d d', function($join){
                $join->on('h.obi_notrans', '=', 'd.obi_notrans');
                $join->on('trunc(h.obi_tgltrans)', '=', 'trunc(d.obi_tgltrans)');
            })
            ->join('tbmaster_prodmast p', function($join){
                $join->on('h.obi_kodeigr', '=', 'p.prd_kodeigr');
                $join->on('d.obi_prdcd', '=', 'p.prd_prdcd');
            })
            ->join('tbmaster_customer c', function($join){
                $join->on('h.obi_kdmember', '=', 'c.cus_kodemember');
            })
            ->where('h.obi_nopb', 'LIKE', $noPB)
            ->where('d.obi_qtyrealisasi', '>', 0)
            ->orderBy('PRD_DESKRIPSIPENDEK', 'ASC')
            ->get();


        $tgl = "";
        $noTrans = "";
        $noPO = "";
        $noPB = "";
        $tglPB = "";
        $kdMember = "";
        $flagKredit = "";
        $arrayItem = array();
        $hargaJual = 0;
        $totalDiskon = 0;
        $total = 0;
        $dppBarang = 0;
        $ppnBarang = 0;
        $totalBelanja = 0;
        $cashback = 0;
        $ekspedisi = 0;

        foreach ($trans as $t){
            if (not(isset($tgl))) {
                $tgl = date('d-m-Y', strtotime($t->obi_tgltrans));
            }
            if (not(isset($noTrans))) {
                $noTrans = $t->obi_notrans;
            }
            if (not(isset($noPO))) {
                $noPO = $t->nopo;
            }
            if (not(isset($noPB))) {
                $noPB = $t->obi_nopb;
            }
            if (not(isset($tglPB))) {
                $tglPB = date('d-m-Y', strtotime($t->obi_tglpb));
            }
            if (not(isset($kdMember))) {
                $kdMember = $t->obi_kdmember;
            }
            if (not(isset($flagKredit))) {
                if($t->cus_flagkredit == "Y"){
                    $flagKredit = "K";
                }
                else {
                    $flagKredit = "T";
                }
            }
            $item['prdcd'] = $t->obi_prdcd;
            $item['nama'] = $t->prd_deskripsipendek;
            $item['satuanJual'] = substr($item['prdcd'], -1, 1);
            if ($item['satuanJual'] == '0'){
                $item['qty'] = $t->obi_qtyrealisasi / $t->prd_frac;
                $item['harga'] = ($t->obi_hargasatuan + $t->obi_ppn) * $t->prd_frac;
                $item['diskon'] = $t->obi_diskon * $t->prd_frac;
            }
            else {
                $item['qty'] = $t->obi_qtyrealisasi;
                $item['harga'] = ($t->obi_hargasatuan + $t->obi_ppn);
                $item['diskon'] = $t->obi_diskon;
            }
            $item['total'] = ($item['qty'] * $item['harga']) - ($item['qty'] * $item['diskon']);

            $hargaJual += ($item['qty'] * $item['harga']);
            $totalDiskon += ($item['qty'] * $item['diskon']);
            array_push($arrayItem, $item);

            if (not(isset($dppBarang))) {
                $dppBarang = $t->obi_realorder;
            }
            if (not(isset($cashback))) {
                $cashback = $t->realcashback;
            }
            if (not(isset($ekspedisi))) {
                $ekspedisi = $t->obi_ekspedisi;
            }
        }
        $total = round($hargaJual - $totalDiskon);
        $ppnBarang = $total - $dppBarang;
        $totalBelanja = $total - $cashback + $ekspedisi;

        $sb = "KLIK INDOGROSIR \r\n";
        $sb .= "----------------------- \r\n";
        $sb .= "DRAFT STRUK \r\n";
        $sb .= "NO PO     : $noPO \r\n";
        $sb .= "NO PB     : $noPB \r\n";
        $sb .= "TGL PB    : $tglPB \r\n";
        $sb .= "KD MEMBER : $kdMember - $flagKredit \r\n";
        $sb .= "============================================= \r\n";
        $sb .= " NO. PLU - NAMA BARANG                        \r\n";
        $sb .= "       QTY    H.SATUAN    DISC          TOTAL \r\n";
        $sb .= "============================================= \r\n";
        $count = 0;
        foreach ($arrayItem as $i){
            $count += 1;
            $sb .= str_pad($count, 4, " ", STR_PAD_LEFT) . " ";
            $sb .= $i['prdcd'] . " - ";
            $sb .= str_pad($i['nama'], 32, " ", STR_PAD_RIGHT) . " \r\n";
            $sb .= str_pad($i['qty'], 10, " ", STR_PAD_LEFT);
            $sb .= str_pad(number_format($i['harga'], 0, ',', '.'), 12, " ", STR_PAD_LEFT);
            $sb .= str_pad(number_format($i['diskon'] * $i['qty'], 0, ',', '.'), 8, " ", STR_PAD_LEFT);
            $sb .= str_pad(number_format(($i['harga'] * $i['qty']) - ($i['diskon'] * $i['qty']), 0, ',', '.'), 15, " ", STR_PAD_LEFT);
            $sb .= " \r\n";
        }
        $sb .= "============================================= \r\n";
        $sb .= "ITEM       : " . str_pad(count($arrayItem). " ITEM", 10, " ", STR_PAD_LEFT) . "\r\n";
        $sb .= "Harga Jual : " . str_pad(number_format($hargaJual, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "DPP        : " . str_pad(number_format($dppBarang, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "PPN        : " . str_pad(number_format($ppnBarang, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "DISKON     : " . str_pad(number_format($totalDiskon, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "CASHBACK   : " . str_pad(number_format($cashback, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "VOUCHER    : " . str_pad(number_format(0, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "EKSPEDISI  : " . str_pad(number_format($ekspedisi, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ." \r\n";
        $sb .= "            ------------ \r\n";
        $sb .= "TOTAL      : " . str_pad(number_format($totalBelanja, 0, ',', '.'), 10, " ", STR_PAD_LEFT) ."\r\n";
        $sb .= "\r\n";

        Storage::disk('local')->put($kdCabang . '/DRAFTSTRUK_' . substr($noPB, 0, 6) . '.TXT', $sb);
    }

    //Memilih koneksi ke Oracle sesuai dengan kode IGR
    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }

    public function getSimConnection($igr_code){
        $con = config('sim_connection.'.$igr_code);
        return $con;
    }

    public static function sendEmail($data) {
        try {
            Mail::queue('email.exception', $data, function ($message) {
                $message->from(env('MAIL_FROM'), env('MAIL_NAME'));
                //$message->to('cs.klik@indogrosir.co.id','CS KlikIndogrosir')->subject('LOG API KlikIndogrosir');
                $message->to('michaelroynaldo17@gmail.com');
            });
        } catch(\Exception $e){

        }
    }

    public static function insertLogs($request, $fungsi, $resp){
        $InputToLog = array();
        $iLogs = array();
        $iLogs['ip_client'] = '172.31.1.32';
        $iLogs['ip_server'] = '172.31.1.32';
        $iLogs['function'] = $fungsi;
        $iLogs['url'] = 'cek:status';
        $iLogs['method'] =  'cek:status';
        $iLogs['response'] = $resp;
        $iLogs['parameter'] = $request;
        $iLogs['create_dt'] = Carbon::now();
        $iLogs['create_by'] = 'API';

        array_push($InputToLog, $iLogs);

        DB::connection('api_igr')->table('logs_aldoapi')->insert($InputToLog);

        if ($iLogs['response'] != 'SUKSES!'){
            self::sendEmail($iLogs);
        }
    }
}
