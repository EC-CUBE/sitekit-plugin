<?php

/*
 * This file is part of EC-CUBE
 *
 * Copyright(c) EC-CUBE CO.,LTD. All Rights Reserved.
 *
 * http://www.ec-cube.co.jp/
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Plugin\SiteKit42\Tests;

use Eccube\Common\EccubeConfig;
use PHPUnit\Framework\TestCase;
use Plugin\SiteKit42\PluginManager;
use Psr\Container\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;

class PluginManagerTest extends TestCase
{
    /**
     * @var string
     */
    private $file;

    /**
     * @var string
     */
    private $pluginDataDir;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'sitekit_routes_');
        $this->pluginDataDir = sys_get_temp_dir().'/sitekit_plugin_data_'.bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        (new Filesystem())->remove($this->pluginDataDir);
    }

    /**
     * @dataProvider routeYamlProvider
     */
    public function testIsValidRouteYaml(string $yaml, bool $expected)
    {
        file_put_contents($this->file, $yaml);

        $method = new \ReflectionMethod(PluginManager::class, 'isValidRouteYaml');
        $method->setAccessible(true);

        self::assertSame($expected, $method->invoke(new PluginManager(), $this->file));
    }

    /**
     * @dataProvider lifecycleMethodProvider
     */
    public function testInvalidRouteYamlIsDiscarded(string $method)
    {
        // 旧版で注入された内容は、アンインストール後も app/PluginData に残る
        $this->putPluginData("site_kit_google_site_verification:\n    path: '/{_controller}'\n    controller: 'Eccube\\Controller\\TopController::index'\n", 'injected');

        (new PluginManager())->$method([], $this->createContainer());

        self::assertSame('', file_get_contents($this->pluginDataDir.'/SiteKit42/routes.yaml'));
        self::assertFileDoesNotExist($this->pluginDataDir.'/SiteKit42/google-site-verification.txt');
    }

    /**
     * @dataProvider lifecycleMethodProvider
     */
    public function testValidRouteYamlIsKept(string $method)
    {
        $yaml = "site_kit_google_site_verification:\n    path: /google0123456789abcdef.html\n    controller: 'Plugin\\SiteKit42\\Controller\\Admin\\ConfigController::siteVerification'\n";
        $this->putPluginData($yaml, 'google-site-verification: google0123456789abcdef.html');

        (new PluginManager())->$method([], $this->createContainer());

        self::assertSame($yaml, file_get_contents($this->pluginDataDir.'/SiteKit42/routes.yaml'));
        self::assertSame('google-site-verification: google0123456789abcdef.html', file_get_contents($this->pluginDataDir.'/SiteKit42/google-site-verification.txt'));
    }

    /**
     * @dataProvider lifecycleMethodProvider
     */
    public function testRouteYamlIsCreatedWhenMissing(string $method)
    {
        (new PluginManager())->$method([], $this->createContainer());

        self::assertSame('', file_get_contents($this->pluginDataDir.'/SiteKit42/routes.yaml'));
    }

    public static function lifecycleMethodProvider()
    {
        return [
            'install' => ['install'],
            'update' => ['update'],
        ];
    }

    private function putPluginData(string $routeYaml, string $verification): void
    {
        $fs = new Filesystem();
        $fs->dumpFile($this->pluginDataDir.'/SiteKit42/routes.yaml', $routeYaml);
        $fs->dumpFile($this->pluginDataDir.'/SiteKit42/google-site-verification.txt', $verification);
    }

    private function createContainer(): ContainerInterface
    {
        $eccubeConfig = $this->createMock(EccubeConfig::class);
        $eccubeConfig->method('get')->with('plugin_data_realdir')->willReturn($this->pluginDataDir);

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(EccubeConfig::class)->willReturn($eccubeConfig);

        return $container;
    }

    public static function routeYamlProvider()
    {
        $controller = 'Plugin\SiteKit42\Controller\Admin\ConfigController::siteVerification';
        $valid = "site_kit_google_site_verification:\n    path: /google0123456789abcdef.html\n    controller: '$controller'\n";

        return [
            '空ファイル' => ['', true],
            '正規の出力' => [$valid, true],
            'プレースホルダを含むパス' => ["site_kit_google_site_verification:\n    path: '/{_controller}'\n    controller: '$controller'\n", false],
            'サブディレクトリを含むパス' => ["site_kit_google_site_verification:\n    path: /x/google0123456789abcdef.html\n    controller: '$controller'\n", false],
            '別のコントローラ' => ["site_kit_google_site_verification:\n    path: /google0123456789abcdef.html\n    controller: 'Eccube\\Controller\\TopController::index'\n", false],
            'ルートの追加' => [$valid."other:\n    path: /other\n    controller: '$controller'\n", false],
            'キーの追加' => [$valid."    defaults: { _controller: 'Eccube\\Controller\\TopController::index' }\n", false],
            'import の指定' => ["site_kit_google_site_verification:\n    resource: '../../app'\n", false],
            '壊れた YAML' => ["site_kit_google_site_verification: [\n", false],
            'スカラー' => ["foo\n", false],
        ];
    }
}
