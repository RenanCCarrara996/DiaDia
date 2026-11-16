<?php



// ============================================================
//  Image Host Helper — Upload de imagens para hospedagem permanente na nuvem
//  Usa a API gratuita do Freeimage.host (sem bloqueio de IP/Cloudflare)
// ============================================================
require_once __DIR__ . '/env.php';

define('IMAGE_API_KEY', getenv('IMAGE_API_KEY') ?: '');

/**
 * Faz o upload de uma imagem e retorna a URL pública permanente.
 *
 * @param string $file_tmp  Caminho temporário do arquivo ($_FILES['campo']['tmp_name'])
 * @return string|null      URL direta da imagem na nuvem, ou null em caso de erro
 */
function uploadImgBB(string $file_tmp): ?string
{
    if (!file_exists($file_tmp)) {
        return null;
    }

    $image_data = file_get_contents($file_tmp);
    if (!$image_data) {
        return null;
    }

    $base64 = base64_encode($image_data);

    $ch = curl_init('https://freeimage.host/api/1/upload');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => [
            'key'    => IMAGE_API_KEY,
            'action' => 'upload',
            'source' => $base64,
            'format' => 'json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false // Evita falhas locais de certificado SSL no Windows
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) {
        return null;
    }

    $result = json_decode($response, true);

    // Se retornou com sucesso, pega a URL direta permanente
    if (isset($result['status_code']) && $result['status_code'] == 200 && isset($result['image']['url'])) {
        return $result['image']['url'];
    }

    return null;
}
