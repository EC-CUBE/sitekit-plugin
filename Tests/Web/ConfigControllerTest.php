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

namespace Plugin\SiteKit42\Tests\Web;

use Eccube\Tests\Web\Admin\AbstractAdminWebTestCase;


/**
 * Class ConfigControllerTest.
 */
class ConfigControllerTest extends AbstractAdminWebTestCase
{
    public function testIndex()
    {
        $this->client->request('GET', $this->generateUrl('site_kit42_admin_config'));
        self::assertTrue($this->client->getResponse()->isSuccessful());
    }

    public function testActionCallbackPublicRouteIsRemoved()
    {
        $this->client->request('GET', '/cube_kit/action_callback');
        self::assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    public function testActionCallbackWithoutNonce()
    {
        $this->client->request('GET', $this->generateUrl('site_kit_action_callback'));
        self::assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    public function testActionCallbackWithoutSessionNonce()
    {
        // 設定画面を開いていない（セッションに nonce が無い）状態で、空の nonce を送っても通らない
        $this->client->request('GET', $this->generateUrl('site_kit_action_callback', ['nonce' => '']));
        self::assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    public function testActionCallbackWithWrongNonce()
    {
        $this->getNonce();
        $this->client->request('GET', $this->generateUrl('site_kit_action_callback', ['nonce' => 'wrong']));
        self::assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    /**
     * @dataProvider invalidTokenProvider
     */
    public function testActionCallbackWithInvalidToken($token)
    {
        $nonce = $this->getNonce();
        $this->client->request('GET', $this->generateUrl('site_kit_action_callback', [
            'nonce' => $nonce,
            'googlesitekit_verification_token' => $token,
            'googlesitekit_verification_token_type' => 'FILE',
        ]));
        self::assertSame(400, $this->client->getResponse()->getStatusCode());

        $routeYaml = $this->eccubeConfig['plugin_data_realdir'].'/SiteKit42/routes.yaml';
        if (file_exists($routeYaml)) {
            self::assertStringNotContainsString($token, (string) file_get_contents($routeYaml));
        }
    }

    public function invalidTokenProvider()
    {
        return [
            ['{_controller}'],
            ['google0123456789abcdef.html/{_controller}'],
            ['../google0123456789abcdef.html'],
            ['<script>alert(1)</script>'],
            ['google0123456789abcdef.html<x>'],
            ['notgoogle.html'],
        ];
    }

    private function getNonce(): string
    {
        $crawler = $this->client->request('GET', $this->generateUrl('site_kit42_admin_config'));
        self::assertTrue($this->client->getResponse()->isSuccessful());

        $href = $crawler->filter('a.btn-primary')->attr('href');
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
        self::assertNotEmpty($query['nonce']);

        return $query['nonce'];
    }
}
