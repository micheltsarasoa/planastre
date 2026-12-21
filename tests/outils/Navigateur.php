<?php
/** Un visiteur du site : garde sa session d'une page à l'autre, comme un navigateur (sans JavaScript). */
final class Navigateur
{
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEFILE => '', // garde les cookies en mémoire
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0',
        ]);
    }

    public function ouvrir(string $page, array $parametres = []): string
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->demander($page . ($parametres ? '?' . http_build_query($parametres) : ''));
    }

    public function envoyer(string $page, array $champs): string
    {
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($champs));
        return $this->demander($page);
    }

    public function codeHttp(): int
    {
        return curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
    }

    private function demander(string $chemin): string
    {
        curl_setopt($this->curl, CURLOPT_URL, 'http://' . ServeurDeTest::adresse() . '/' . $chemin);
        $reponse = curl_exec($this->curl);
        if ($reponse === false) {
            throw new RuntimeException("$chemin : " . curl_error($this->curl));
        }
        return $reponse;
    }
}
