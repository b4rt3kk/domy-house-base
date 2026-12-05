<?php
namespace Base\Form;

abstract class AbstractForm extends \Laminas\Form\Form
{
    use \Base\Traits\ServiceManagerTrait;
    
    const UPLOAD_ERR_OK = 0;
    const UPLOAD_ERR_INI_SIZE = 1;
    const UPLOAD_ERR_FORM_SIZE = 2;
    const UPLOAD_ERR_PARTIAL = 3;
    const UPLOAD_ERR_NO_FILE = 4;
    const UPLOAD_ERR_NO_TMP_DIR = 6;
    const UPLOAD_ERR_CANT_WRITE = 7;
    const UPLOAD_ERR_EXTENSION = 8;
    
    public static $phpFileUploadErrors = [
        self::UPLOAD_ERR_OK => 'There is no error, the file uploaded with success',
        self::UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
        self::UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
        self::UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
        self::UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        self::UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
        self::UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        self::UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
    ];
    
    protected $isInitialized = false;
    
    protected $csrfValidation = true;
    
    protected $csrfTimeout = 600;
    
    protected $cancelUrl;
    
    protected $specialElementsTypes = [
        \Laminas\Form\Element\Csrf::class,
    ];
    
    public function getIsInitialized()
    {
        return $this->isInitialized;
    }

    public function setIsInitialized($isInitialized)
    {
        $this->isInitialized = $isInitialized;
    }
    
    public function getCsrfValidation()
    {
        return $this->csrfValidation;
    }

    /**
     * Ustaw flagę walidacji CSRF.
     * Spowoduje to automatyczne dodanie elementu formularza typu csrf.
     * W przypadku używania innego sposobu renderowania formularza niż base/form należy samemu dodać renderowanie tego elementu wewnątrz form.
     * 
     * Info: https://olegkrivtsov.github.io/using-zend-framework-3-book/html/en/Advanced_Usage_of_Forms/Form_Security_Elements.html
     * @param boolean $csrfValidation
     */
    public function setCsrfValidation($csrfValidation)
    {
        $this->csrfValidation = $csrfValidation;
    }
    
    public function getCsrfTimeout()
    {
        return $this->csrfTimeout;
    }

    public function setCsrfTimeout($csrfTimeout)
    {
        $this->csrfTimeout = $csrfTimeout;
    }
    
    /**
     * Pobierz typy specjalnych elementów formularza
     * @return array
     */
    public function getSpecialElementsTypes()
    {
        return $this->specialElementsTypes;
    }

    public function setSpecialElementsTypes($specialElementsTypes)
    {
        $this->specialElementsTypes = $specialElementsTypes;
    }
    
    public function getCancelUrl()
    {
        return $this->cancelUrl;
    }

    public function setCancelUrl($cancelUrl)
    {
        $this->cancelUrl = $cancelUrl;
    }
    
    /**
     * Ustaw url powrotu na podstawie parametrów route
     * @param string $name
     * @param array $params
     * @param array $options
     * @param boolean $reuseMatchedParams
     */
    public function setCancelRoute($name = null, $params = [], $options = [], $reuseMatchedParams = false)
    {
        $this->setCancelUrl($this->getUrlFromRoute($name, $params, $options, $reuseMatchedParams));
    }
    
    /**
     * Pobierz specjalne elementy formularza
     * @return \Laminas\Form\Element[]
     */
    public function getSpecialElements()
    {
        $return = [];
        $specialElementsTypes = $this->getSpecialElementsTypes();
        $elements = $this->getElements();
        
        foreach ($elements as $element) {
            foreach ($specialElementsTypes as $type) {
                if ($element instanceof $type) {
                    $return[] = $element;
                    break;
                }
            }
        }
        
        return $return;
    }
    
    public function init()
    {
        parent::init();
        
        $isCsrfValidation = $this->getCsrfValidation();
        
        if ($isCsrfValidation) {
            $this->add([
                'type' => \Base\Form\Element\Csrf::class,
                'name' => 'csrf',
                'options' => [
                    'csrf_options' => [
                        'timeout' => $this->getCsrfTimeout(),
                    ],
                ],
            ]);
        }
        
        $this->setIsInitialized(true);
    }
    
    /** Search criteria may be omitted; this mode is enabled only by a paginator. */
    protected $paginatorFilter = false;

    public function setPaginatorFilter(bool $enabled = true): void
    {
        $this->paginatorFilter = $enabled;
    }

    public function getInputFilter(): \Laminas\InputFilter\InputFilterInterface
    {
        $filter = parent::getInputFilter();
        if ($this->paginatorFilter) {
            $this->makeSearchCriteriaOptional($this, $filter);
        }
        return $filter;
    }

    private function makeSearchCriteriaOptional(
        \Laminas\Form\FieldsetInterface $fieldset,
        \Laminas\InputFilter\InputFilterInterface $filter
    ): void {
        foreach ($fieldset->getElements() as $name => $element) {
            // Technical/security elements retain their original validation contract.
            if (in_array($element->getAttribute('type'), ['hidden', 'submit', 'button', 'reset', 'file', 'password'], true)
                || $element instanceof \Laminas\Form\Element\Csrf) continue;
            $element->removeAttribute('required');
            $element->removeAttribute('aria-required');
            if ($filter->has($name)) {
                $input = $filter->get($name);
                if ($input instanceof \Laminas\InputFilter\InputInterface) {
                    $input->setRequired(false);
                    $input->setAllowEmpty(true);
                    $input->setContinueIfEmpty(false);
                }
            }
        }
        foreach ($fieldset->getFieldsets() as $name => $child) {
            if ($filter->has($name) && $filter->get($name) instanceof \Laminas\InputFilter\InputFilterInterface) {
                $this->makeSearchCriteriaOptional($child, $filter->get($name));
            }
        }
    }

    public function initInputFilter()
    {
        $inputFilter = $this->getInputFilter();
        $elements = $this->getElements();
        
        foreach ($elements as $element) {
            /* @var $element \Laminas\Form\Element */
            $isRequired = !empty($element->getAttribute('required'));
            
            $inputFilter->add([
                'name' => $element->getName(),
                'required' => $isRequired,
            ]);
        }
    }
    
    public function getPhpFileUploadErrors()
    {
        return $this->phpFileUploadErrors;
    }

    public function setPhpFileUploadErrors($phpFileUploadErrors)
    {
        $this->phpFileUploadErrors = $phpFileUploadErrors;
    }
    
    public function getValues()
    {
        return $this->data;
    }
    
    public function isCancelled($name = 'cancel_form')
    {
        $values = $this->getValues();
        
        return isset($values[$name]);
    }
    
    /**
     * Metoda nadpisuje domyślną metodę ustawiającą dane dla formularza.
     * Rozszerza sprawdzanie dla elementu typu File, gdzie w przypadku nie przesłania go w formularzu i tak były sprawdzane validatory.
     * Dlatego w przypadku nie przesłania pliku dane pliku są w ogóle usuwane z tablicy wejściowej.
     * @param iterable $data
     * @return \Laminas\Form\Form
     */
    public function setData(iterable $data)
    {
        $elements = $this->getElements();
        
        foreach ($data as $key => $value) {
            if ($value === false) {
                // zamiana wartości boolean false na string 0
                $data[$key] = '0';
            }
        }

        foreach ($elements as $element) {
            /* @var $element \Laminas\Form\Element */
            $name = $element->getName();
            $isMultiple = false;
            
            if (strpos($name, '[]') === strlen($name) - 2) {
                // jest to element tablicowy
                $isMultiple = true;
                // wycięcie z nazwy elementu nazwy tablicowej
                $name = rtrim($name, '[]');
            }

            if ($element instanceof \Laminas\Form\Element\File) {
                $filesData = $data[$name];
                
                if (!$isMultiple) {
                    // jeśli nie jest to tablica plików to przerobienie na tablicę
                    $filesData = [$data[$name]];
                }
                
                foreach ($filesData as $key => $values) {
                    if ($values['error'] === self::UPLOAD_ERR_NO_FILE) {
                        // w przypadku gdy w ogóle nie przesłano pliku usunięcie jego danych z tablicy przesłanych plików
                        unset($filesData[$key]);
                    }
                }
                
                // żaden plik nie został przesłany
                if (empty($filesData)) {
                    // usunięcie z tablicy z przesłanymi danymi
                    unset($data[$name]);
                }
            }
        }
        
        return parent::setData($data);
    }
    
    public function getRequestData()
    {
        $data = [];
        
        $serviceManager = $this->getServiceManager();
        $request = $serviceManager->get('Request');
        /* @var $request \Laminas\ApiTools\ContentNegotiation\Request */
        
        if ($request->isPost()) {
            $data = array_merge($data, $request->getPost()->toArray());
        }
        
        return $data;
    }
    
    /**
     * Pobierz domyślne id formularza, które generowane jest na podstawie nazwy klasy formularza
     * @return string
     */
    public function getFormId()
    {
        return str_replace(['\\'], ['_'], get_class($this));
    }

    protected function getUploadFileErrorExplained($errorNo)
    {
        $phpErrors = $this->getPhpFileUploadErrors();
        
        return $phpErrors[$errorNo];
    }
    
    protected function button($name, $value, $options = [])
    {
        $options['name'] = $name;
        $options['attributes'] = [
            'class' => 'btn btn-secondary',
        ];

        $this->submit($value, $options);
    }
    
    protected function submit($value = 'Submit', $options = [])
    {
        $name = array_key_exists('name', $options) ? $options['name'] : 'submit_form';
        $attributes = [
            'class' => 'btn btn-primary w-100 mb-2 p-3',
            'value' => $value,
        ];
        
        if (isset($options['attributes'])) {
            $attributes = array_merge($attributes, $options['attributes']);
        }
        
        $config = array_merge($options, [
            'type' => \Laminas\Form\Element\Submit::class,
            'name' => $name,
            'attributes' => $attributes,
        ]);
        
        $this->add($config);
    }
    
    protected function cancel($value = 'Cancel', $options = [])
    {
        $name = array_key_exists('name', $options) ? $options['name'] : 'cancel_form';
        
        if (!empty($options['attributes']['class'])) {
            $options['attributes']['class'] = 'btn form-button-cancel w-100 ' . $options['attributes']['class'];
        } else {
            $options['attributes']['class'] = 'btn btn-secondary form-button-cancel w-100 p-3';
        }
        
        $options['attributes']['data-cancel-url'] = $this->getCancelUrl();
        
        $config = array_merge_recursive($options, [
            'type' => \Laminas\Form\Element\Button::class,
            'name' => $name,
            'options' => [
                'label' => $value,
            ],
        ]);
        
        $this->add($config);
    }
    
    protected function actionUrlButton($value, $options = [])
    {
        if (empty($options['url'])) {
            throw new \Exception("Url przekierowania nie może być puste");
        }
        
        $options['attributes']['data-url'] = $options['url'];
        
        if (!empty($options['attributes']['class'])) {
            $options['attributes']['class'] = 'btn form-button-direct_url ' . $options['attributes']['class'];
        } else {
            $options['attributes']['class'] = 'btn btn-primary form-button-direct_url';
        }
        
        $this->submit($value, $options);
    }
    
    protected function clear($value = 'Clear', $options = [])
    {
        $options['name'] = 'clear_form';
        $options['attributes'] = [
            'class' => 'btn btn-secondary w-100 p-3',
        ];

        $this->submit($value, $options);
    }

    protected function addClearStart($values, $label = '-- wybierz --')
    {
        return ['' => $label] + $values;
    }
    
    /**
     * Wygeneruj url string na podstawie parametrów route
     * @param string $name
     * @param array $params
     * @param array $options
     * @param boolean $reuseMatchedParams
     */
    protected function getUrlFromRoute($name = null, $params = [], $options = [], $reuseMatchedParams = false)
    {
        $manager = $this->getServiceManager()->get('ViewHelperManager');
        /* @var $m \Laminas\View\HelperPluginManager */
        $plugin = $manager->get('url');
        /* @var $plugin \Laminas\View\Helper\Url */
        
        $url = $plugin($name, $params, $options, $reuseMatchedParams);
        
        return $url;
    }
    
    /**
     * Pobierz wartości słownikowe dla wskazanych parametrów
     * @param array $params
     * @return array
     */
    protected function getDictionaryData($params = [])
    {
        $dictionary = $this->getServiceManager()->get(\Base\Dictionary::class);
        /* @var $dictionary \Base\Dictionary */
        $dictionary->init();
        
        if (!empty($params['name'])) {
            $dictionary->setDictionaryName($params['name']);
        }

        if (!empty($params['id'])) {
            $dictionary->setIdKey($params['id']);
        }

        if (!empty($params['modelName'])) {
            $dictionary->setModelName($params['modelName']);
        }

        if (!empty($params['nameFields'])) {
            $dictionary->setNameFields($params['nameFields']);
        }

        if (!empty($params['where'])) {
            $dictionary->setWhere($params['where']);
        }

        if (!empty($params['separator'])) {
            $dictionary->setSeparator($params['separator']);
        }
        
        return $dictionary->getDictionary();
    }
}
