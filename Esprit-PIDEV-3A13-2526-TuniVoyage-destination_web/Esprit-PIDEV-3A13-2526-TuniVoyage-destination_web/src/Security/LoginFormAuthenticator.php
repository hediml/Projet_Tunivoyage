<?php

namespace App\Security;

use App\Repository\UserRepository;
use App\Validation\Legacy\LegacyAttributeValidator;
use App\Validation\Legacy\Utilisateur\LoginInput;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class LoginFormAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly UserRepository $userRepository
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $input = new LoginInput(
            (string) $request->request->get('email', ''),
            (string) $request->request->get('password', '')
        );
        $csrfToken = (string) $request->request->get('_csrf_token');
        $validationError = LegacyAttributeValidator::firstError($input);

        if (null !== $validationError) {
            throw new CustomUserMessageAuthenticationException($validationError);
        }

        $request->getSession()->set('_last_username', $input->email);

        return new Passport(
            new UserBadge($input->email, fn (string $userEmail) => $this->userRepository->findOneByEmailAddress($userEmail)),
            new CustomCredentials(
                static fn (string $plainPassword, $user): bool => $user->isPasswordValid($plainPassword),
                $input->password
            ),
            [
                new CsrfTokenBadge('authenticate', $csrfToken),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?RedirectResponse
    {
        // 1. Determine target path
        $targetPath = $this->getTargetPath($request->getSession(), $firewallName);
        if (!$targetPath) {
            if (in_array('ROLE_ADMIN', $token->getRoleNames(), true)) {
                $targetPath = $this->urlGenerator->generate('app_admin_dashboard');
            } else {
                $targetPath = $this->urlGenerator->generate('app_home');
            }
        }

        // 2. Save it to session for after face login
        $request->getSession()->set('face_login_target', $targetPath);

        // 3. Force redirect to face login
        return new RedirectResponse($this->urlGenerator->generate('app_face_login'));
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
