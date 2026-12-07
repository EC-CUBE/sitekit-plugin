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

namespace Plugin\SiteKit42;


use Eccube\Plugin\AbstractPluginManager;
use Psr\Container\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Eccube\Common\EccubeConfig;
use Plugin\SiteKit42\Controller\Admin\ConfigController;

class PluginManager extends AbstractPluginManager
{
    /**
     * サイト確認用ルートのパスの形式.
     * 更新時に旧版の ConfigController が読み込まれていても動くよう、ConfigController の定数には依存しない.
     */
    private const ROUTE_PATH_PATTERN = '/\A\/google[0-9a-zA-Z]{1,64}\.html\z/';

    public function install(array $meta, ContainerInterface $container)
    {
        // アンインストールしても app/PluginData は残るため、再インストール時も更新時と同じ検査を行う
        $this->resetInvalidRouteYaml($container->get(EccubeConfig::class)->get('plugin_data_realdir').'/SiteKit42');
    }

    public function update(array $meta, ContainerInterface $container)
    {
        $this->resetInvalidRouteYaml($container->get(EccubeConfig::class)->get('plugin_data_realdir').'/SiteKit42');
    }

    /**
     * routes.yaml が無ければ空で作成し、想定外の内容であれば破棄する.
     */
    private function resetInvalidRouteYaml(string $dataDir): void
    {
        $fs = new Filesystem();
        $routeYaml = $dataDir.'/routes.yaml';
        if (!$fs->exists($routeYaml) || !$this->isValidRouteYaml($routeYaml)) {
            // 想定外の内容（旧版の脆弱性により書き込まれたルート定義など）は破棄する
            $fs->dumpFile($routeYaml, '');
            $fs->remove($dataDir.'/google-site-verification.txt');
        }
    }

    /**
     * routes.yaml が本プラグインの生成する形式（サイト確認用ルート 1 件のみ）であるかを判定する.
     */
    private function isValidRouteYaml(string $routeYaml): bool
    {
        try {
            $routes = Yaml::parse((string) file_get_contents($routeYaml));
        } catch (\Exception $e) {
            return false;
        }

        if ($routes === null) {
            return true;
        }

        if (!is_array($routes) || array_keys($routes) !== ['site_kit_google_site_verification']) {
            return false;
        }

        $route = $routes['site_kit_google_site_verification'];

        return is_array($route)
            && array_keys($route) === ['path', 'controller']
            && is_string($route['path'])
            && preg_match(self::ROUTE_PATH_PATTERN, $route['path'])
            && $route['controller'] === ConfigController::class.'::siteVerification';
    }
}
