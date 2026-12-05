<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Base/Db/Table/AbstractEntity.php';
require_once dirname(__DIR__) . '/src/Base/Config/Paginator/ViewConfig.php';
require_once dirname(__DIR__) . '/src/Base/Paginator.php';

use Base\Session\BrowserSession;
use PHPUnit\Framework\TestCase;

final class PaginatorColumnsTest extends TestCase
{
    protected function setUp(): void
    {
        BrowserSession::setCurrent(new BrowserSession(null));
    }

    private function paginator(string $id = 'columns_test'): \Base\Paginator
    {
        $entity = new class extends \Base\Db\Table\AbstractEntity {};
        $entity->setHeadersMapping([
            'name' => ['title' => 'Nazwa', 'sortable' => true],
            'optional' => ['title' => 'Dodatkowe', 'defaultVisible' => false],
            'secret' => ['title' => 'Sekret', 'selectable' => false],
            'outside' => ['title' => 'Poza zakresem'],
        ]);
        $paginator = new class($entity) extends \Base\Paginator {
            private $entity;
            public function __construct($entity) { parent::__construct(); $this->entity = $entity; }
            protected function getModel($modelName = null) {
                return new class($this->entity) {
                    private $entity;
                    public function __construct($entity) { $this->entity = $entity; }
                    public function getEntity() { return $this->entity; }
                };
            }
        };
        $paginator->setPaginatorId($id);
        $paginator->setHeaders(['name', 'optional', 'secret']);
        return $paginator;
    }

    public function testDefaultsAndAllowlist(): void
    {
        $paginator = $this->paginator();
        self::assertSame(['name', 'optional'], array_keys($paginator->getColumnOptions()));
        self::assertSame(['name'], $paginator->getVisibleHeaders());
        $container = BrowserSession::current()->bag(\Base\Paginator::getColumnPreferencesStorageName('columns_test'));
        $container->selection = ['optional', 'secret', 'name', 'outside', 'optional'];
        self::assertSame(['name', 'optional'], $paginator->getVisibleHeaders());
        self::assertSame(['name'], $this->paginator('other_list')->getVisibleHeaders());
        $paginator->getViewConfig()->setTableOptions(['showIndex' => false]);
        self::assertSame('base/table', $paginator->getViewConfig()->getListPartial());
        self::assertSame(['name', 'optional'], $paginator->getVisibleHeaders());
        self::assertArrayNotHasKey('secret', $paginator->getColumnOptions());
        self::assertSame($paginator->getColumnSelectionToken(), $paginator->getColumnSelectionToken());
        self::assertNotSame($paginator->getColumnSelectionToken(), $this->paginator('other_list')->getColumnSelectionToken());
    }

    public function testEntityMetadataWorksWithoutATableGateway(): void
    {
        $paginator = new class extends \Base\Paginator {
            protected $headers = ['name','private'];
            public function getRowPrototype(): \Base\Db\Table\AbstractEntity
            {
                $entity = new class extends \Base\Db\Table\AbstractEntity {};
                $entity->setHeadersMapping(['name'=>['title'=>'Nazwa','sortable'=>true],
                    'private'=>['title'=>'Prywatne','selectable'=>false]]);
                return $entity;
            }
        };
        $paginator->setPaginatorId('native_rows');
        self::assertSame(['name'], $paginator->getVisibleHeaders());
        $paginator->getNavigationToken();
        $paginator->setFilterData(['sort'=>['name'=>'DESC','private'=>'ASC']]);
        self::assertSame(['name'=>'DESC'], $paginator->getSortingData());
    }

    public function testNavigationConstraintsSurviveExistingSessionData(): void
    {
        $paginator = $this->paginator();
        $session = BrowserSession::current();
        $settings = $session->bag($paginator->getStorageContainerName());
        $settings->itemsPerPage = '20';
        self::assertSame(20, $paginator->getItemsPerPage());
        $settings->itemsPerPage = '21';
        $paginator->setItemsPerPage(5);
        self::assertSame(5, $paginator->getItemsPerPage());
        $settings->sort = ['name'=>'ASC', 'optional'=>'DESC', 'outside'=>'DESC'];
        self::assertSame(['name'=>'ASC'], $paginator->getSortingData());
        $settings->sort = ['name'=>'other'];
        self::assertSame([], $paginator->getSortingData());
        $paginator->setSortingOptions([1=>'Najnowsze']);
        $token = $paginator->getNavigationToken();
        $policy = $session->existingBag(\Base\Paginator::getColumnPreferencesStorageName('columns_test'));
        self::assertSame($token, $policy->token);
        self::assertSame(['name'], $policy->navigation['columnName']);
        self::assertSame(['1'], $policy->navigation['sortBy']);
        self::assertNull($session->existingBag('not_rendered'));
    }

    public function testEmptySelectionResetAndFilterIsolation(): void
    {
        $paginator = $this->paginator();
        $container = BrowserSession::current()->bag(\Base\Paginator::getColumnPreferencesStorageName('columns_test'));
        $container->selection = [];
        self::assertSame(['name'], $paginator->getVisibleHeaders());
        $paginator->setFilterData(['name' => 'Dom']);
        $paginator->clearFilterData();
        self::assertSame(['name'], $paginator->getVisibleHeaders());
        $container->selection = ['secret', 'outside'];
        self::assertSame(['name'], $paginator->getVisibleHeaders());
        $container->selection = null;
        self::assertSame(['name'], $paginator->getVisibleHeaders());
        $paginator->getViewConfig()->setListPartial('custom/cards');
        self::assertSame([], $paginator->getColumnOptions());
        self::assertSame(['name', 'optional', 'secret'], $paginator->getVisibleHeaders());
    }
    public function testTableDoesNotRenderUnselectedOrForbiddenFields(): void
    {
        $paginator = $this->paginator();
        $entity = new class extends \Base\Db\Table\AbstractEntity {};
        $entity->setHeadersMapping(['name' => ['title' => 'Nazwa']]);
        $entity->exchangeArray(['name'=>'Widoczny tekst','optional'=>'Ukryty tekst','secret'=>'Sekret']);
        $resolver=new \Laminas\View\Resolver\TemplateMapResolver(['base/table'=>dirname(__DIR__).'/src/view/partials/table.phtml']);
        if (method_exists(\Laminas\View\Renderer\PhpRenderer::class,'setResolver')) {
            $view=new \Laminas\View\Renderer\PhpRenderer();$view->setResolver($resolver);
        } else {
            $helpers=new \Laminas\View\HelperPluginManager(new \Laminas\ServiceManager\ServiceManager(),[
                'services'=>['inlineScript'=>new \Laminas\View\Helper\InlineScript(new \Laminas\Escaper\Escaper(),new \Laminas\View\Helper\Doctype())],
            ]);
            $view=new \Laminas\View\Renderer\PhpRenderer($helpers,$resolver,false);
        }
        $html=$view->render('base/table',['paginator'=>$paginator,'data'=>[$entity],'headers'=>$paginator->getVisibleHeaders(),
            'responsive'=>true,'allow_mass_actions'=>false]);
        self::assertStringContainsString('Widoczny tekst', $html);
        self::assertStringNotContainsString('Ukryty tekst', $html);
        self::assertStringNotContainsString('Sekret', $html);
    }

}
