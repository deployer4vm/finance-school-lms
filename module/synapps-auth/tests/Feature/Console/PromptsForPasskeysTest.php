<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use VmEngine\SynAuth\Console\Commands\Concerns\PromptsForPasskeys;

/**
 * The trait's rp_id check, called outside a command.
 */
function passkeyDomainErrorFor(string $domain): ?string
{
    $prompts = new class
    {
        use PromptsForPasskeys;

        public function check(string $domain): ?string
        {
            return $this->passkeyDomainError($domain);
        }
    };

    return $prompts->check($domain);
}

/**
 * Runs the trait's HTTPS warning in a throwaway command and returns what it printed.
 */
function passkeyHttpsWarningOutput(): string
{
    $command = new class extends Command
    {
        use PromptsForPasskeys;

        protected $signature = 'test:passkey-https-warning';

        public function handle(): int
        {
            $this->warnIfPasskeysNeedHttps();

            return 0;
        }
    };

    $command->setLaravel(app());
    $output = new BufferedOutput;
    $command->run(new ArrayInput([]), $output);

    return $output->fetch();
}

beforeEach(function () {
    Config::set('app.url', 'https://app.example.com');
});

it('accepts a blank domain, the APP_URL host and its parent domains', function (string $domain) {
    expect(passkeyDomainErrorFor($domain))->toBeNull();
})->with([
    'blank (use APP_URL host)' => [''],
    'the APP_URL host' => ['app.example.com'],
    'a parent domain' => ['example.com'],
    'any case and padding' => ['  Example.COM '],
]);

it('rejects a domain browsers would refuse for this APP_URL', function (string $domain) {
    expect(passkeyDomainErrorFor($domain))->toBeString();
})->with([
    'with a scheme' => ['https://example.com'],
    'with a port' => ['example.com:443'],
    'with a path' => ['example.com/login'],
    'an unrelated domain' => ['other.test'],
    'a partial label' => ['pp.example.com'],
    'a subdomain of the host' => ['login.app.example.com'],
    'a top-level domain' => ['com'],
]);

it('accepts a single-label host such as localhost when it is the APP_URL host', function () {
    Config::set('app.url', 'http://localhost:8000');

    expect(passkeyDomainErrorFor('localhost'))->toBeNull();
});

it('warns that passkeys need HTTPS when APP_URL is plain http on a real host', function () {
    Config::set('app.url', 'http://synapsev3.test');

    expect(passkeyHttpsWarningOutput())->toContain('HTTPS');
});

it('does not warn about HTTPS for https or a local address', function (string $url) {
    Config::set('app.url', $url);

    expect(passkeyHttpsWarningOutput())->not->toContain('HTTPS');
})->with([
    'https' => ['https://app.example.com'],
    'localhost' => ['http://localhost:8000'],
    'loopback' => ['http://127.0.0.1'],
]);
