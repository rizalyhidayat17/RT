<?php
// ========================================================
// KONFIGURASI DAN HELPER FONNTE WHATSAPP API
// SI-RT Universitas Jember
// ========================================================

if (!defined('FONNTE_TOKEN')) {
    define('FONNTE_TOKEN', 'hbTzLenRwd48RfR8nogd');
}

if (!function_exists('kirim_wa_fonnte')) {
    /**
     * Kirim Pesan WhatsApp via Fonnte
     *
     * @param string $target Nomor HP / WhatsApp penerima
     * @param string $pesan Pesan teks (mendukung format bold *, italic _, emoji)
     * @return array Status pengiriman
     */
    function kirim_wa_fonnte($target, $pesan) {
        $token = FONNTE_TOKEN;
        
        // Bersihkan format nomor dari spasi, strip, dan karakter non-angka
        $clean_target = preg_replace('/[^0-9]/', '', (string)$target);
        
        if (empty($clean_target) || strlen($clean_target) < 8) {
            return [
                'status'  => false,
                'message' => 'Nomor WhatsApp tidak valid (' . $target . ')',
                'detail'  => null
            ];
        }

        // Jika diawali 08, ubah ke 628 untuk kepastian Fonnte atau biarkan Fonnte dengan countryCode 62
        if (substr($clean_target, 0, 1) === '0') {
            $formatted_target = '62' . substr($clean_target, 1);
        } elseif (substr($clean_target, 0, 2) === '62') {
            $formatted_target = $clean_target;
        } else {
            $formatted_target = '62' . $clean_target;
        }

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => array(
                'target'      => $formatted_target,
                'message'     => $pesan,
                'countryCode' => '62'
            ),
            CURLOPT_HTTPHEADER => array(
                'Authorization: ' . $token
            ),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ));

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return [
                'status'  => false,
                'message' => 'Koneksi cURL Gagal: ' . $err,
                'detail'  => $err
            ];
        }

        $res_json = json_decode($response, true);
        if (isset($res_json['status']) && $res_json['status'] == true) {
            return [
                'status'  => true,
                'message' => 'Pesan WhatsApp berhasil dikirim ke antrean Fonnte',
                'detail'  => $res_json
            ];
        } else {
            $reason = $res_json['reason'] ?? ($res_json['message'] ?? 'Gagal mengirim pesan');
            return [
                'status'  => false,
                'message' => $reason,
                'detail'  => $res_json
            ];
        }
    }
}
