<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class SeoService
{
    protected $title = null;
    protected $description = null;
    protected $image = null;
    protected $keywords = [];
    protected $canonical = null;
    protected $ogData = [];
    protected $twitterData = [];
    protected $jsonLdData = [];

    public function title($title)
    {
        $this->title = $title;
        return $this;
    }

    public function description($description)
    {
        $this->description = $description;
        return $this;
    }

    public function image($image)
    {
        $this->image = $image;
        return $this;
    }

    public function keywords(array $keywords)
    {
        $this->keywords = $keywords;
        return $this;
    }

    public function canonical($url)
    {
        $this->canonical = $url;
        return $this;
    }

    public function og($key, $value)
    {
        $this->ogData[$key] = $value;
        return $this;
    }

    public function twitter($key, $value)
    {
        $this->twitterData[$key] = $value;
        return $this;
    }

    public function jsonLd(array $data)
    {
        $this->jsonLdData[] = $data;
        return $this;
    }

    public function render()
    {
        $html = '';

        // Title
        if ($this->title) {
            $html .= "<title>" . e($this->title) . "</title>\n";
        }

        // Meta Description
        if ($this->description) {
            $html .= '<meta name="description" content="' . e($this->description) . '">' . "\n";
        }

        // Keywords
        if (!empty($this->keywords)) {
            $html .= '<meta name="keywords" content="' . e(implode(', ', $this->keywords)) . '">' . "\n";
        }

        // Canonical
        if ($this->canonical) {
            $html .= '<link rel="canonical" href="' . e($this->canonical) . '">' . "\n";
        }

        // Open Graph
        if ($this->title) {
            $html .= '<meta property="og:title" content="' . e($this->title) . '">' . "\n";
        }
        if ($this->description) {
            $html .= '<meta property="og:description" content="' . e($this->description) . '">' . "\n";
        }
        if ($this->image) {
            $html .= '<meta property="og:image" content="' . e(asset($this->image)) . '">' . "\n";
        }
        foreach ($this->ogData as $key => $value) {
            $html .= '<meta property="og:' . e($key) . '" content="' . e($value) . '">' . "\n";
        }

        // Twitter Card
        if ($this->title) {
            $html .= '<meta name="twitter:title" content="' . e($this->title) . '">' . "\n";
        }
        if ($this->description) {
            $html .= '<meta name="twitter:description" content="' . e($this->description) . '">' . "\n";
        }
        if ($this->image) {
            $html .= '<meta name="twitter:image" content="' . e(asset($this->image)) . '">' . "\n";
        }
        foreach ($this->twitterData as $key => $value) {
            $html .= '<meta name="twitter:' . e($key) . '" content="' . e($value) . '">' . "\n";
        }

        // JSON-LD Schema
        foreach ($this->jsonLdData as $schema) {
            $html .= '<script type="application/ld+json">' . json_encode($schema) . '</script>' . "\n";
        }

        return $html;
    }

    public function getTitle()
    {
        return $this->title ?? setting('site_name', 'GPT Marketplace');
    }

    public function getDescription()
    {
        return $this->description ?? setting('meta_description', '');
    }

    public function getImage()
    {
        return $this->image;
    }
}
