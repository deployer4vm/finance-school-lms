<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SynDB\Modules\Academy\Factories\CertificateFactory;

class Certificate extends Model
{
    use HasFactory;

    protected $table = 'academy_certificates';

    protected $fillable = ['public_id', 'number', 'verification_token', 'enrollment_id', 'student_name', 'course_title', 'course_version', 'issuer_name', 'issued_at', 'issued_by', 'revoked_at', 'revocation_reason'];

    protected function casts(): array
    {
        return ['issued_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    protected static function newFactory(): CertificateFactory
    {
        return CertificateFactory::new();
    }
}
