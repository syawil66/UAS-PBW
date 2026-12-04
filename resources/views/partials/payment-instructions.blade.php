@php($bank = config('payment.bank'))

<div class="payment-instructions" style="background: #1f1f1f; border: 1px solid #555; border-radius: 12px; padding: 20px; line-height: 1.7;">
    <h3 style="font-family: serif; font-weight: normal; font-size: 20px; margin-bottom: 12px; color: #E6E0D4;">
        Instruksi Transfer Bank
    </h3>

    <p style="color: #C9C2B6; font-size: 14px; margin-bottom: 12px;">
        Transfer tepat sebesar
        <strong style="color: #E6E0D4;">Rp{{ number_format((float) $order->total_price, 0, ',', '.') }}</strong>
        ke rekening toko berikut:
    </p>

    <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 14px;">
        <tbody>
            <tr>
                <td style="padding: 6px 0; color: #A0A0A0; width: 42%;">Bank</td>
                <td style="padding: 6px 0; color: #E6E0D4; font-weight: bold;">{{ $bank['name'] }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #A0A0A0;">Atas nama</td>
                <td style="padding: 6px 0; color: #E6E0D4; font-weight: bold;">{{ $bank['account_holder'] }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #A0A0A0;">Nomor rekening</td>
                <td style="padding: 6px 0; color: #E6E0D4; font-weight: bold; letter-spacing: 0.5px;">
                    {{ $bank['account_number'] }}
                </td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #A0A0A0;">Nomor pesanan</td>
                <td style="padding: 6px 0; color: #E6E0D4; font-weight: bold;">#{{ $order->id }}</td>
            </tr>
        </tbody>
    </table>

    <ol style="margin: 0 0 12px 18px; padding: 0; color: #C9C2B6; font-size: 14px;">
        <li>Lakukan transfer melalui ATM, mobile banking, atau internet banking.</li>
        <li>Simpan bukti transfer (foto/screenshot).</li>
        <li>Unggah bukti transfer pada halaman detail pesanan.</li>
        <li>Tunggu admin memeriksa mutasi rekening toko. Pembayaran belum lunas sampai dikonfirmasi admin.</li>
    </ol>

    <p style="color: #A0A0A0; font-size: 12px; margin: 0;">
        Gunakan nomor pesanan <strong>#{{ $order->id }}</strong> sebagai berita transfer agar mudah diperiksa.
        Bukti transfer hanya dapat dilihat oleh Anda dan admin.
    </p>
</div>
