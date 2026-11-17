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

use PHPUnit\Framework\TestCase;
use Plugin\SiteKit42\PluginManager;

class PluginManagerTest extends TestCase
{
    /**
     * @var string
     */
    private $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'sitekit_routes_');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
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
