<body style="width: 600px; border:1px solid #CCC; border-radius: 1%; margin: 0 auto;">
<table class="table table-striped table-condensed table-responsive" style="color: #333;
              font-size: 14px;
              font-weight: 700;
              font-family: 'Lato,sans-serif;';
              padding: 10px;" width="100%">
    <tbody>
    <tr class="warning">
        <td style="text-align: center;" colspan="3">
            <img src="{{ env('URL').'logo.png' }}" style="padding-bottom: 10px;font-style: italic;color: #999;"  alt="LogoKlikIndogrosir">
            {{--<img src="{{ asset('image/logo.png') }}" style="padding-bottom: 10px;font-style: italic;color: #999;"  alt="LogoKlikIndogrosir">--}}
        </td>
    </tr>


    <tr class="warning">
        <td style="text-align: left; padding-left:20px; font-size: 18px;" colspan="3">
            <span> LOG ERROR API KLIK INDOGROSIR - PB IDM</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left:20px;">
            <span>IP Client</span>
        </td>
        <td style="text-align: left;">
            :
        </td>
        <td style="text-align: left;">
            <span style="color: #005FAF;">{{ $ip_client }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left:20px;">
            <span>IP Server</span>
        </td>
        <td style="text-align: left;">
            :
        </td>
        <td style="text-align: left;">
            <span style="color: #005FAF;">{{ $ip_server }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left:20px;">
            <span>Function</span>
        </td>
        <td style="text-align: left;">
            :
        </td>
        <td style="text-align: left;">
            <span style="color: #005FAF;">{{ $function }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left:20px;">
            <span>URL</span>
        </td>
        <td style="text-align: left;">
            :
        </td>
        <td style="text-align: left;">
            <span style="color: #005FAF;">{{ $url }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left:20px;">
            <span>Tanggal</span>
        </td>
        <td style="text-align: left;">
            :
        </td>
        <td style="text-align: left;">
            <span style="color: #005FAF;">{{ $create_dt['date'] }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left:20px;">
            <span>Response</span>
        </td>
        <td style="text-align: left;">
            :
        </td>
        <td style="text-align: left;">
            <span style="color: #005FAF;">{{ $response }}</span>
        </td>
    </tr>
    </tbody>
</table>
</body>
