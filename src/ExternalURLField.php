<?php

namespace Sunnysideup\ExternalURLField;

use Override;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Core\Convert;
use SilverStripe\Forms\UrlField;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * ExternalURLField.
 *
 * Form field for entering, saving, validating external urls.
 */
class ExternalURLField extends UrlField
{
    /**
     * @var array
     */
    protected $config = [];

    /**
     * Default configuration.
     *
     * URL validation regular expression was sourced from
     *
     * @see https://gist.github.com/dperini/729294
     *
     * @var array
     */
    private static $default_config = [
        'defaultparts' => [
            'scheme' => 'https',
        ],
        'removeparts' => [
            'scheme' => false,
            'user' => true,
            'pass' => true,
            'host' => false,
            'port' => false,
            'path' => false,
            'query' => false,
            'fragment' => false,
        ],
        'html5validation' => true,
        'validregex' => '%^(?:(?:https?)://)(?:\S+(?::\S*)'
            . '?@|\d{1,3}(?:\.\d{1,3}){3}|(?:(?:[a-z\d\x{00a1}-\x{ffff}]+-?)*[a-z\d\x{00a1}-\x{ffff}]+)'
            . '(?:\.(?:[a-z\d\x{00a1}-\x{ffff}]+-?)*[a-z\d\x{00a1}-\x{ffff}]+)*(?:\.[a-z\x{00a1}-\x{ffff}]{2,6}))'
            . '(?::\d+)?(?:[^\s]*)?$%iu',
    ];

    public function __construct($name, $title = null, $value = null)
    {
        $this->config = $this->config()->default_config;

        parent::__construct($name, $title, $value);
    }

    #[Override]
    public function Type()
    {
        return 'url text';
    }

    /**
     * @param string $name
     * @param mixed  $val
     */
    public function setConfig($name, $val = null)
    {
        if (is_array($name) && null === $val) {
            foreach ($name as $n => $value) {
                $this->setConfig($n, $value);
            }

            return $this;
        }

        if (is_array($this->config[$name])) {
            if (! is_array($val)) {
                user_error(sprintf('The value for %s must be an array', $name));
            }

            $this->config[$name] = array_merge($this->config[$name], $val);
        } elseif (isset($this->config[$name])) {
            $this->config[$name] = $val;
        }

        return $this;
    }

    /**
     * @param string $name Optional, returns the whole configuration array if empty
     *
     * @return array|mixed
     */
    public function getConfig($name = null)
    {
        if ($name) {
            return $this->config[$name] ?? null;
        }

        return $this->config;
    }

    /**
     * Set additional attributes.
     *
     * @return array Attributes
     */
    #[Override]
    public function getAttributes()
    {
        $parentAttributes = parent::getAttributes();
        $attributes = [];

        if (! isset($parentAttributes['placeholder'])) {
            $attributes['placeholder'] = $this->config['defaultparts']['scheme'] . '://example.com'; //example url
        }

        if ($this->config['html5validation']) {
            $attributes += [
                'type' => 'url', //html5 field type
                'pattern' => 'https?://[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(/.*)?', //valid urls only
            ];
        }

        return array_merge(
            $parentAttributes,
            $attributes
        );
    }

    /**
     * Rebuild url on save.
     *
     * @param string           $url
     * @param array|DataObject $data {@see Form::loadDataFrom}
     *
     * @return $this
     */
    #[Override]
    public function setValue($url, $data = null)
    {
        if ($url) {
            $url = $this->rebuildURL($url);
        }

        return parent::setValue($url, $data);
    }

    /**
     * Server side validation, using a regular expression.
     *
     * @param mixed $validator
     */
    #[Override]
    public function validate(): ValidationResult
    {
        $result = parent::validate();

        /**
         * @deprecated FormField::Value() has been deprecated. It will be replaced by getFormattedValue() and getValue().
         * See: https://docs.silverstripe.org/en/5/changelogs/5.4.0/#deprecated-api
         */
        $this->value = trim(string: (string) $this->getValue());
        $regex = $this->config['validregex'];
        // never allow quotes, angle brackets, backticks or whitespace in a url (they break out of html attributes),
        // and only http(s) urls are valid.
        if ($this->value && (preg_match('/[\s"\'<>`]/u', (string) $this->value) || ! preg_match('#^https?://#i', (string) $this->value))) {
            $result->addError(
                _t('ExternalURLField.VALIDATION', 'Please enter a valid URL'),
                ValidationResult::TYPE_ERROR
            );

            return $result;
        }

        if ($this->value && $regex && ! preg_match($regex, $this->value)) {
            $result->addError(
                _t('ExternalURLField.VALIDATION', 'Please enter a valid URL'),
                ValidationResult::TYPE_ERROR
            );
        }

        return $result;
    }

    #[Override]
    public function RightTitle()
    {
        // only link to http(s) urls and always escape the value for use in an attribute.
        if ($this->getValue() && preg_match('#^https?://#i', (string) $this->getValue())) {
            return DBHTMLText::create_field(DBHTMLText::class, parent::RightTitle() . '<a href="' . Convert::raw2att((string) $this->getValue()) . '" target="_blank" onclick="event.stopPropagation();" rel="noreferrer noopener">open ↗</a>');
        }

        return parent::RightTitle();
    }

    /**
     * Add config scheme, if missing.
     * Remove the parts of the url we don't want.
     * Set any defaults, if missing.
     * Remove any trailing slash, and rebuild.
     *
     * @param mixed $url
     *
     * @return string
     */
    protected function rebuildURL($url)
    {
        $defaults = $this->config['defaultparts'];
        if (! preg_match('#^[a-zA-Z]+://#', (string) $url)) {
            $url = $defaults['scheme'] . '://' . $url;
        }

        $parts = parse_url((string) $url);
        if (! $parts) {
            //can't parse url, abort
            return '';
        }

        // only http(s): no javascript:, data: and the like.
        if (isset($parts['scheme']) && ! in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)) {
            return '';
        }

        foreach (array_keys($parts) as $part) {
            if (true === $this->config['removeparts'][$part]) {
                unset($parts[$part]);
            }
        }

        // this causes errors!
        // $parts = array_filter($defaults, fn ($default) => ! isset($parts[$part]));

        return rtrim(URLBuilder::build($defaults, $parts), '/');
    }
}
