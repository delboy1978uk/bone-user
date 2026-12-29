<?php

namespace Bone\Test\User\Controller;

use Barnacle\Container;
use Bone\Controller\Init;
use Bone\Contracts\Service\TranslatorInterface;
use Bone\Mail\Service\MailService;
use Bone\Paseto\PasetoService;
use Bone\Server\SiteConfig;
use Bone\User\Controller\BoneUserController;
use Bone\View\ViewEngine;
use Bone\View\ViewEngineInterface;
use Codeception\Test\Unit;
use Del\Entity\User;
use Del\Service\UserService;
use Del\SessionManager;
use Laminas\Diactoros\ServerRequest;
use Psr\Http\Message\ResponseInterface;

/**
 * Regression test for issue #19: the change email form is built on LoginForm
 * and used to render the "Remember me" radio button as well.
 */
class ChangeEmailFormTest extends Unit
{
    /** @var ViewEngine */
    private $view;

    private function createController(): BoneUserController
    {
        $container = new Container();
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('translate')->willReturnArgument(0);
        $this->view = $this->createMock(ViewEngine::class);
        $config = $this->createMock(SiteConfig::class);
        $config->method('getLogo')->willReturn('/img/logo.png');
        $config->method('getTitle')->willReturn('Test Site');
        $container[TranslatorInterface::class] = $translator;
        $container[ViewEngineInterface::class] = $this->view;
        $container[SiteConfig::class] = $config;
        $container[SessionManager::class] = SessionManager::getInstance();

        $userService = $this->createMock(UserService::class);
        $mailService = $this->createMock(MailService::class);
        $pasetoService = $this->createMock(PasetoService::class);

        $controller = new BoneUserController($userService, $mailService, '/user/home', 'layouts::admin', $pasetoService);

        return Init::controller($controller, $container);
    }

    public function testChangeEmailFormDoesNotRenderRememberMeField()
    {
        $controller = $this->createController();
        $rendered = null;

        $this->view->expects($this->once())
            ->method('render')
            ->with(
                'boneuser::change-email',
                $this->callback(static function (array $params) use (&$rendered): bool {
                    $rendered = $params;
                    return true;
                })
            )
            ->willReturn('content!');

        $request = (new ServerRequest())->withAttribute('user', new User());
        $response = $controller->changeEmailAction($request);

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertIsArray($rendered);
        $this->assertArrayHasKey('form', $rendered);
        $form = $rendered['form'];
        $this->assertNull($form->getField('remember'), 'The change email form must not contain the remember me field');
        $this->assertNotNull($form->getField('email'));
        $this->assertNotNull($form->getField('password'));
    }

    public function testLoginFormStillRendersRememberMeField()
    {
        $controller = $this->createController();
        $rendered = null;

        $this->view->expects($this->once())
            ->method('render')
            ->with(
                'boneuser::login',
                $this->callback(static function (array $params) use (&$rendered): bool {
                    $rendered = $params;
                    return true;
                })
            )
            ->willReturn('content!');

        $response = $controller->loginAction(new ServerRequest());

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertIsArray($rendered);
        $this->assertNotNull($rendered['form']->getField('remember'), 'The login form must keep the remember me field');
    }
}
