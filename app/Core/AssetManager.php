<?php

namespace App\Core;

class AssetManager
{
    protected array $cssFiles = [];
    protected array $jsFiles = [];
    protected array $jsInline = [];
    protected array $jsData = [];

    public function loadCss(string $url): void {
        $this->cssFiles[] = $url;
    }

    public function loadJs(string $url): void {
        $this->jsFiles[] = $url;
    }

    public function addJsInline(string $js): void {
        $this->jsInline[] = $js;
    }

    public function setJsData(string $key, $value): void {
        $this->jsData[$key] = $value;
    }

    public function renderCss(): string
    {
        $out = '';

        foreach ($this->cssFiles as $file) {
            if (str_starts_with($file, 'http')) {
                $out .= '<link rel="stylesheet" href="' . $file . '" />';
                continue;
            }

            $path = $_SERVER['DOCUMENT_ROOT'] . BASE_URL . '/' . ltrim($file, '/');
            $ver = file_exists($path) ? filemtime($path) : time();

            $out .= '<link rel="stylesheet" href="' . asset($file) . '?v=' . $ver . '" />';
        }

        return $out;
    }

    public function renderJs(): string {
        $out = '';

        foreach ($this->jsFiles as $file) {
            if (str_starts_with($file, 'http')) {
                $out .= '<script src="'.$file.'" nonce="'.csp_nonce().'" defer></script>';
                continue;
            }

            $path = $_SERVER['DOCUMENT_ROOT'] . BASE_URL . '/' . ltrim($file, '/');
            $ver = file_exists($path) ? filemtime($path) : time();

            $out .= '<script src="'.asset($file).'?v='.$ver.'" nonce="'.csp_nonce().'" defer></script>';
        }

        return $out;
    }

    public function renderInlineJs(): string
    {
        if (empty($this->jsInline)) {
            return '';
        }

        $out = '<script nonce="' . csp_nonce() . '">';

        foreach ($this->jsInline as $js) {
            $out .= $js . "\n";
        }

        $out .= "</script>";

        return $out;
    }

    public function renderJsData(): string
    {
        if (empty($this->jsData)) {
            return '';
        }

        return '<script nonce="' . csp_nonce() . '">window.AppData = ' .
            json_encode($this->jsData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) .
            ';</script>';
    }
}