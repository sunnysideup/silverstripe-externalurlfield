<?php

namespace Sunnysideup\ExternalURLField;

use Override;
use SilverStripe\Core\Config\Config;
use SilverStripe\Forms\FormField;
use SilverStripe\Core\Convert;
use SilverStripe\ORM\FieldType\DBVarchar;

class ExternalURL extends DBVarchar
{
    private static $casting = [
        'Domain' => ExternalURL::class,
        'DomainShort' => 'Varchar',
        'URL' => ExternalURL::class,
        'Path' => 'Varchar',
    ];

    /**
     * Remove ugly parts of a url to make it nice.
     */
    public function Nice(): string
    {
        if ($this->value) {
            $parts = parse_url($this->URL());
            if ($parts) {
                $remove = ['scheme', 'user', 'pass', 'port', 'query', 'fragment'];
                foreach ($remove as $part) {
                    unset($parts[$part]);
                }
            }

            return rtrim(URLBuilder::build([], $parts), '/');
        }

        return '';
    }

    /**
     * Get just the domain of the url.
     */
    public function Domain()
    {
        if ($this->value) {
            return parse_url($this->URL(), PHP_URL_HOST);
        }

        return '';
    }

    /**
     * Get just the domain of the url without the www subdomain and without https://.
     */
    public function DomainShort()
    {
        if ($this->value) {
            $parsedUrl = parse_url($this->URL());
            $host = $parsedUrl['host'] ?? '';
            // Remove 'www.' if present.
            $domain = preg_replace('/^www\./', '', $host);
            return $domain;
        }

        return '';
    }

    /**
     * Remove the www subdomain, if present.
     */
    public function NoWWW()
    {
        //https://stackoverflow.com/questions/23349257/trim-a-full-string-instead-of-using-trim-with-characters
        return $url = preg_replace('/^(www\.)*/', '', (string) $this->value);
    }

    public function Path()
    {
        if ($this->value) {
            return trim((string) parse_url((string) $this->URL(), PHP_URL_PATH), '/');
        }

        return '';
    }

    /**
     * Scaffold the ExternalURLField for this ExternalURL.
     *
     * @param null|mixed $title
     * @param null|mixed $params
     */
    #[Override]
    public function scaffoldFormField(?string $title = null, array $params = []): ?FormField
    {
        $field = ExternalURLField::create($this->name, $title);
        $field->setMaxLength($this->getSize());

        return $field;
    }

    #[Override]
    public function forTemplate(): string
    {
        if ($this->value) {
            // this is output in templates, so it must be escaped.
            return Convert::raw2xml((string) $this->URL());
        }

        return '';
    }

    #[Override]
    public function saveInto($dataObject): void
    {
        $url = (string) $this->value;
        if ($url !== '' && $url !== '0') {
            $config = Config::inst()->get(ExternalURLField::class, 'default_config');
            $defaults = $config['defaultparts'];
            if (! preg_match('#^[a-zA-Z]+://#', $url)) {
                $url = $defaults['scheme'] . '://' . $url;
            }

            $parts = parse_url($url);
            // only http(s): no javascript:, data: and the like.
            if ($parts && isset($parts['scheme']) && ! in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)) {
                $parts = false;
            }

            if ($parts) {
                //can't parse url, abort

                foreach (array_keys($parts) as $part) {
                    if (true === $config['removeparts'][$part]) {
                        unset($parts[$part]);
                    }
                }

                // this causes errors!
                // $parts = array_filter($defaults, fn ($default) => ! isset($parts[$part]));

                $this->value = rtrim(URLBuilder::build($defaults, $parts), '/');
            } else {
                $this->value = '';
            }
        } else {
            $this->value = '';
        }

        parent::saveInto($dataObject);
    }

    public function Icon(): string
    {
        return 'https://icons.duckduckgo.com/ip3/' . $this->DomainShort() . '.ico';
    }
}
