<body style="width: 600px; border:1px solid #CCC; border-radius: 1%; margin: 0 auto;">
<table class="table table-striped table-condensed table-responsive"
       style="color: #333;
              font-size: 13px;
              font-weight: 700;
              font-family: 'Lato,sans-serif;';
              padding: 10px;"
       width="100%">
    <tbody>
    <tr class="warning">
        <td style="text-align: center;" colspan="2">
            <img src="{{ env('URL').'logo.png' }}" style="padding-bottom: 10px;font-style: italic;color: #999;" alt="LogoKlikIndogrosir">
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center; font-size: 20px;" colspan="2">
            <span> Terima kasih telah berbelanja di <a style="color:#005FAF; text-decoration: none;" href="https://www.klikindogrosir.com/public/">KlikIndogrosir.com</a>!</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;padding-bottom: 10px;" colspan="2">
            <span>Pesanan Anda Telah Kami Proses. Mohon Segera Menyelesaikan Pembayaran Anda.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;width: 50%;font-size: 14px;">
            <span> Nomor Pesanan </span>
        </td>
        <td style="text-align: center;width: 50%;font-size: 14px;">
            <span> Metode Pembayaran </span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;width: 50%;">
            #<span style="color: steelblue;">{{ $noPB }}</span>
        </td>
        <td style="text-align: center;width: 50%;" rowspan="2">
            <img src="{{ env('URL').'logo-bca.png' }}" style="width: 80px; font-style: italic;color: #999;" alt="LogoBCA">
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;width: 50%;">
            <span> {{ $tanggalTransaksi }} </span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;width: 50%;">
            <span> &nbsp; </span>
        </td>
        <td style="text-align: center;width: 50%;">
            <span> Transfer BCA </span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;width: 50%;font-size: 14px;">
            <span> Total Pembayaran </span>
        </td>
        <td style="text-align: center;width: 50%;">
            <span style="color:steelblue;"> {{ $nomorRekening }} </span>
        </td>
    </tr>
    <tr class="warning">
        <td style="text-align: center;width: 50%;">
            Rp <span style="color:steelblue;"> {{ $totalBiaya }}</span>
        </td>
        <td style="text-align: center;width: 50%;">
            <span> a/n PT Inti Cakrawala Citra </span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center; padding-top: 5px;" colspan="2">
            Untuk melihat riwayat pemesanan Anda, silahkan kunjungi
            <a href="https://www.klikindogrosir.com/public/">
                <button style="padding: 2px 10px;
                            color: white;
                            background: Steelblue;
                            border-radius: 5%;
                            border: 1px solid steelblue;
                            margin-left: 5px;
                            cursor: pointer;">
                    History Pesanan
                </button>
            </a>
        </td>
    </tr>

    <tr class="warning">
        <td colspan="2">
            <hr style="margin: 5px 5px 0px 5px;">
            <table class="table table-striped table-condensed table-responsive" style="color: #555;
                            font-size: 13px;
                            font-weight: 700;
                            padding: 5px;
                            font-family: 'Lato,sans-serif;';">
                <tbody>
                <tr class="warning">
                    <td style="text-align: left;width: 5%; padding-right: 20px;padding-left: 20px;" rowspan="3">
                        <img src="{{ env('URL').'warning.png' }}" style="width: 50px;font-style: italic;color: #999;" alt="Warning">
                    </td>
                    <td style="text-align: left;">
                        Mohon Konfirmasi Setelah Anda Melakukan Transfer.
                    </td>
                </tr>

                <tr class="warning">
                    <td style="text-align: left;">
                        Apabila Pembayaran Belum Kami Terima Hingga {{ $tanggalNow }} 15.00 WIB,
                    </td>
                </tr>

                <tr><td style="text-align: left;">
                        Maka Kami Akan Mengirimkan Total Pembayaran Baru Keesokkan Harinya.
                    </td>
                </tr>
                </tbody>
            </table>
            <hr style="margin: 0px 5px 5px 5px;">
        </td>
    </tr>

    <tr>
        <td style="text-align: center;font-size: 12px;font-style: italic;" colspan="2">
            *Email ini dibuat secara otomatis, mohon tidak mengirimkan balasan ke Email ini
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; padding-top: 10px;" colspan="2">
            <span>Hormat Kami,</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; font-size: 14px;" colspan="2">
            <span>Tim KlikIndogrosir</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 12px; " colspan="2">
            <img src="{{ env('URL').'logo.png' }}" style="font-style: italic;color: #999;width: 150px;" alt="LogoKlikIndogrosir">
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; " colspan="2">
            <span>Head Office Indogrosir Ancol</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; " colspan="2">
            <span>Jl. Ancol Barat no 9-10, Ancol, Pademangan, Jakarta Utara 14430</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; " colspan="2">
            Telp : (021) 6983 0063
        </td>
    </tr>
    </tbody>
</table>
</body>