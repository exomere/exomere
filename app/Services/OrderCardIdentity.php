<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

final class OrderCardIdentity
{
    public readonly string $number;

    private readonly string $encrypted;

    public function __construct(
        public readonly string $type,
        #[\SensitiveParameter] string $input,
        #[\SensitiveParameter] string $residentNumber,
    ) {
        $number = preg_replace('/[\s-]/u', '', $type === 'member' ? $residentNumber : $input);
        if ($type === 'member') {
            $number = substr($number, 0, 6);
        }
        if ($type === 'business') {
            if (! preg_match('/^[0-9]{10}$/D', $number)) {
                throw new InvalidArgumentException('법인카드의 사업자등록번호 10자리를 입력해 주세요.');
            }
        } elseif (in_array($type, ['personal', 'member'], true)) {
            if (! preg_match('/^[0-9]{6}$/D', $number) || ! checkdate((int) substr($number, 2, 2), (int) substr($number, 4, 2), 2000 + (int) substr($number, 0, 2))) {
                throw new InvalidArgumentException('카드 명의자의 생년월일 6자리(YYMMDD)를 직접 입력해 주세요.');
            }
        } else {
            throw new InvalidArgumentException('카드 인증 방식을 선택해 주세요.');
        }

        $this->number = $number;
        // Ensure encryption succeeds before any card in a split payment is charged.
        $this->encrypted = Crypt::encryptString($number);
    }

    public function forStorage(): array
    {
        return ['card_identity_type' => $this->type, 'card_identity_encrypted' => $this->encrypted];
    }

    public static function display(object $card): string
    {
        if (empty($card->card_identity_encrypted)) {
            return '—';
        }

        try {
            $number = Crypt::decryptString($card->card_identity_encrypted);
        } catch (DecryptException $e) {
            return '확인 불가';
        }

        $label = match ($card->card_identity_type ?? '') {
            'business' => '법인',
            'personal' => '개인',
            default => '회원',
        };

        return $label.' '.str_repeat('*', max(0, strlen($number) - 2)).substr($number, -2);
    }
}
