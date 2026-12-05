<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/Base/Form/AbstractForm.php';

final class FilterViewForm extends \Base\Form\AbstractForm {}

final class PaginatorFilterViewTest extends \PHPUnit\Framework\TestCase
{
    private $previousSession;
    protected function setUp():void
    {
        $this->previousSession=\Base\Session\BrowserSession::current();
        \Base\Session\BrowserSession::setCurrent(new \Base\Session\BrowserSession(null));
    }
    protected function tearDown():void {\Base\Session\BrowserSession::setCurrent($this->previousSession);}

    private function render(array $data, bool $validate = false): array
    {
        $form = new FilterViewForm();
        $form->init();
        $form->add(['name'=>'id','type'=>'number','attributes'=>['min'=>1]]);
        $form->setPaginatorFilter();
        $form->initInputFilter();
        $form->setData($data);
        if ($validate) $form->isValid();
        $before = $form->getMessages();
        $paginator = new class($data) {
            public function __construct(private array $data) {}
            public function getFilterData() { return $this->data; }
        };
        $view = new class extends \Laminas\View\Renderer\PhpRenderer {
            public function partial($name, $params) { return '<form></form>'; }
        };
        $view->setResolver(new \Laminas\View\Resolver\TemplateMapResolver([
            'filter'=>dirname(__DIR__, 2).'/src/view/partials/paginator_filter.phtml',
        ]));
        $html = $view->render('filter', compact('form','paginator'));
        self::assertSame($before, $form->getMessages(), 'Rendering must not validate or alter field errors');
        return [$html, $form];
    }

    public function testInitialGetAndSavedFiltersStayCollapsed(): void
    {
        foreach ([[], ['id'=>''], ['id'=>'12'], ['csrf'=>'old','submit'=>'1'], ['id'=>'0']] as $data) {
            [$html] = $this->render($data);
            self::assertStringContainsString('accordion-button collapsed', $html);
            self::assertStringContainsString('aria-expanded="false"', $html);
            self::assertStringNotContainsString('collapse show', $html);
            self::assertSame(isset($data['id']) && $data['id'] !== '', str_contains($html, '[Tak]'));
        }
    }

    public function testInvalidPostAndExpiredCsrfStayExpanded(): void
    {
        foreach ([['id'=>'bad'], ['id'=>'1','csrf'=>'expired']] as $data) {
            [$html,$form] = $this->render($data, true);
            self::assertNotEmpty($form->getMessages());
            self::assertStringContainsString('collapse show', $html);
            self::assertStringContainsString('aria-expanded="true"', $html);
            self::assertStringNotContainsString('accordion-button collapsed', $html);
        }
    }
}
