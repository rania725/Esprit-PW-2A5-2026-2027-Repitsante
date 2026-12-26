<?php
declare(strict_types=1);

final class GeminiApiException extends RuntimeException
{
}

final class GeminiApi
{
    private const MODEL = 'gemini-3.5-flash-lite';

    public static function generate(array $contents, string $systemInstruction, array $generationConfig): string
    {
        $apiKey = trim((string) getenv('GEMINI_API_KEY'));
        if ($apiKey === '') {
            throw new GeminiApiException('Gemini n’est pas configuré. Définissez GEMINI_API_KEY côté serveur puis redémarrez Apache.');
        }
        if (!function_exists('curl_init')) {
            throw new GeminiApiException('Gemini est indisponible : activez l’extension PHP cURL dans le php.ini utilisé par Apache.');
        }

        try {
            $requestBody = json_encode([
                'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
                'contents' => $contents,
                'generationConfig' => $generationConfig,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (JsonException $exception) {
            throw new GeminiApiException('Les données du dossier ne peuvent pas être préparées pour Gemini.', 0, $exception);
        }

        $curl = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . self::MODEL . ':generateContent');
        if ($curl === false) {
            throw new GeminiApiException('Impossible de démarrer la connexion à Gemini.');
        }

        $optionsSet = curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
        ]);
        if (!$optionsSet) {
            $curlError = curl_error($curl);
            curl_close($curl);
            error_log('GeminiApi cURL setup error: ' . $curlError);
            throw new GeminiApiException('Impossible de préparer la requête Gemini.');
        }

        $responseBody = curl_exec($curl);
        $curlError = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($responseBody === false) {
            error_log('GeminiApi cURL error: ' . $curlError);
            throw new GeminiApiException('Connexion à Gemini impossible. Vérifiez l’accès Internet et le certificat TLS du serveur.');
        }
        if ($status < 200 || $status >= 300) {
            error_log('GeminiApi HTTP status: ' . $status);
            throw new GeminiApiException(self::httpErrorMessage($status));
        }

        try {
            $apiResponse = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('GeminiApi invalid JSON response.');
            throw new GeminiApiException('La réponse Gemini est illisible. Aucun résultat n’a été conservé.', 0, $exception);
        }

        $candidate = is_array($apiResponse) ? ($apiResponse['candidates'][0] ?? null) : null;
        if (!is_array($candidate) || ($candidate['finishReason'] ?? '') !== 'STOP') {
            $finishReason = is_array($candidate) ? (string) ($candidate['finishReason'] ?? 'inconnue') : 'absente';
            error_log('GeminiApi missing or incomplete candidate; finish reason: ' . $finishReason);
            throw new GeminiApiException('Gemini n’a pas terminé une réponse exploitable. Aucun résultat n’a été conservé.');
        }

        $parts = is_array($candidate['content']['parts'] ?? null) ? $candidate['content']['parts'] : [];
        $responseText = '';
        foreach ($parts as $part) {
            if (is_array($part) && ($part['thought'] ?? false) !== true && is_string($part['text'] ?? null)) {
                $responseText .= $part['text'];
            }
        }
        $responseText = trim($responseText);
        if ($responseText === '') {
            error_log('GeminiApi returned an empty response.');
            throw new GeminiApiException('Gemini a retourné une réponse vide. Aucun résultat n’a été conservé.');
        }

        return $responseText;
    }

    private static function httpErrorMessage(int $status): string
    {
        if ($status === 401 || $status === 403) {
            return 'Gemini a refusé la clé API (HTTP ' . $status . '). Vérifiez son activation et l’accès à la Gemini API.';
        }
        if ($status === 404) {
            return 'Le modèle Gemini configuré est introuvable (HTTP 404). Vérifiez la disponibilité du modèle pour votre projet.';
        }
        if ($status === 429) {
            return 'Le quota Gemini est atteint (HTTP 429). Vérifiez les quotas du projet puis réessayez.';
        }
        if ($status >= 500) {
            return 'Le service Gemini est temporairement indisponible (HTTP ' . $status . '). Réessayez plus tard.';
        }

        return 'Gemini a refusé la demande (HTTP ' . $status . '). Vérifiez la requête et la configuration puis réessayez.';
    }
}
