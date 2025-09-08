<body style="width: 600px; border:1px solid #CCC">
<table class="table table-striped table-condensed table-responsive" style=";
color: #333;
font-size: 12px;
font-weight: 600;
padding-bottom: 5px;
padding-left: 5px;
padding-right: 5px;
padding-top: 5px;
font-family: 'Lato,sans-serif;';
" width="100%">

<tbody>
    <tr class="warning">
        <td colspan="2">
            <img src="http://172.31.1.32/aldoapi/resources/assets/logo.png"
                   style="width: 200px; border-right:1px solid #999;">
        </td>
        <td style="text-align: left; font-size: 15px; font-weight: 700;" colspan="6">
            Terima kasih telah berbelanja di <a href="http://192.168.11.157/klikigr/public/">Klikindogrosir.com</a>!
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left" colspan="8">
            <span> Pesanan Anda Telah Kami Proses.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left" colspan="8">
            <span> Mohon Segera Menyelesaikan Pembayaran Anda.</span>
        </td>
    </tr>

    <tr class="warning">
        <th style="text-align: left;padding-left: 50px;color: #222;font-size: 14px;" colspan="8">
            <b> {{ str_pad("Total Transaksi", 50, " ", STR_PAD_RIGHT) }} : Rp
                {{ str_pad($totalTransaksi, 12, " ", STR_PAD_LEFT) }}
            </b>
        </th>
    </tr>

    <tr class="warning">
        <th style="text-align: left;padding-left: 50px;color: #222;font-size: 14px;" colspan="8">
            <b> {{ str_pad("Biaya Kirim", 50, " ", STR_PAD_RIGHT) }} : Rp
                {{ str_pad($biayaKirim, 12, " ", STR_PAD_LEFT) }}
            </b>
        </th>
    </tr>

    <tr class="warning">
        <th style="text-align: left;padding-left: 50px;color: #222;font-size: 14px;" colspan="8">
            <b> {{ str_pad("Total Biaya", 50, " ", STR_PAD_RIGHT) }} : Rp
                {{ str_pad($totalBiaya, 12, " ", STR_PAD_LEFT) }}
            </b>
        </th>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-top: 10px;" colspan="8">
            <span> Mohon dapat dilakukan pembayaran via transfer pada hari ini sebelum jam 15.00 WIB. <br>
                Apabila pembayaran belum kita terima sebelum jam 15.00 WIB, maka kami akan mengirimkan total transaksi baru keesokan harinya.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-top: 15px;" colspan="8">
            <span>Pembayaran dapat dilakukan via transfer</span>
        </td>
    </tr>

    <tr>
        <th style="text-align: left;padding-left: 50px;color: #222;font-size: 14px;" colspan="8">
            <span><b> Bank BCA </b></span>
        </th>
    </tr>

    <tr class="warning">
        <th style="text-align: left;padding-left: 50px;color: #222;font-size: 14px;" colspan="8">
            <span><b> No. Rek : {{ $nomorRekening }} </b></span>
        </th>
    </tr>

    <tr class="warning">
        <th style="text-align: left;padding-left: 50px;color: #222;font-size: 14px;" colspan="8">
            <span><b> an. PT Inti Cakrawala Citra</b></span>
        </th>
    </tr>

    <tr class="warning">
        <th style="text-align: left;padding-top: 10px;" colspan="8">
            <span> Mohon konfirmasinya kembali setelah melakukan transfer.</span>
        </th>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-top: 15px;" colspan="8">
            <span> Untuk melihat riwayat pemesanan Anda, silahkan kunjungi halaman <a href="http://192.168.11.157/klikigr/public/history">History Pesanan</a>.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;" colspan="8">
            <span> Atas perhatiannya kami ucapkan terima kasih.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-top: 30px;" colspan="8">
            <span> Hormat Kami,</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left" colspan="8">
            <span>{{ $namaAdmin }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left" colspan="8">
            <span> Admin Klikindogrosir {{ $namaCabang }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left" colspan="8">
            <span> Email : {{ $emailAdmin }}</span>
        </td>
    </tr>
</tbody>
</table>
</body>