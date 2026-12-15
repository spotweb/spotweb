<?php

use PHPUnit\Framework\TestCase;

class ServicesSigningPhpTest extends TestCase
{
    public function testGeneratedKeySignsAndVerifiesComment()
    {
        $signing = new Services_Signing_Php();
        $keyPair = $signing->createPrivateKey(null);
        $messageId = 'fixture@example.invalid';
        $signed = $signing->signMessage($keyPair['private'], '<'.$messageId.'>');

        $this->assertTrue($signing->verifyComment([
            'messageid'      => $messageId,
            'user-signature' => $signed['signature'],
            'user-key'       => $signed['publickey'],
        ]));
        $this->assertSame($signed['publickey'], $signing->getPublicKey($keyPair['private']));
        $this->assertSame($signed['publickey'], $signing->getPublicKey($keyPair['public']));
    }

    public function testSignaturesAreCompatibleWithOpenSsl()
    {
        if (!extension_loaded('openssl')) {
            $this->markTestSkipped('Requires the OpenSSL extension');
        }

        $signing = new Services_Signing_Php();
        $openssl = new Services_Signing_Openssl();
        $keys = $openssl->createPrivateKey(__DIR__.'/../../../lib/openssl/openssl.cnf');
        $messageId = 'compatibility@example.invalid';
        $message = '<'.$messageId.'>';
        $signed = $signing->signMessage($keys['private'], $message);
        $comment = ['messageid' => $messageId, 'user-signature' => $signed['signature'], 'user-key' => $signed['publickey']];

        $this->assertSame(1, $openssl->verifyComment($comment));
        $this->assertTrue(openssl_sign($message, $signature, $keys['private'], OPENSSL_ALGO_SHA1));
        $comment['user-signature'] = base64_encode($signature);
        $this->assertTrue($signing->verifyComment($comment));
    }
}
