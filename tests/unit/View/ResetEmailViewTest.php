<?php

namespace Bone\Test\User\View;

use Codeception\Test\Unit;

class ResetEmailViewTest extends Unit
{
    private function render(array $message): string
    {
        $view = new class {
            public function t(string $key, string $domain): string
            {
                return $key;
            }

            public function alert(array $message): string
            {
                return $message[0];
            }

            public function render(string $file, array $message): string
            {
                ob_start();
                include $file;

                return ob_get_clean();
            }
        };

        return $view->render(dirname(__DIR__, 3) . '/src/View/BoneUser/reset-email.php', $message);
    }

    public function testSuccess()
    {
        $html = $this->render(['email changed', 'success']);
        $this->assertStringContainsString('email changed', $html);
        $this->assertStringContainsString('changeemail.success', $html);
        $this->assertStringNotContainsString('There was a problem.', $html);
    }

    public function testFailure()
    {
        $html = $this->render(['link expired', 'danger']);
        $this->assertStringContainsString('link expired', $html);
        $this->assertStringContainsString('There was a problem.', $html);
        $this->assertStringNotContainsString('changeemail.success', $html);
    }
}
