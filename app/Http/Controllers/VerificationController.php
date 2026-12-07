<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Logistik\LogBaDocument;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function show(string $code): View
    {
        $document = LogBaDocument::query()
            ->with(['loan', 'subject:id,name,rank_name,nip', 'issuer:id,name,rank_name'])
            ->where('verification_code', $code)
            ->first();

        return view('verification.show', [
            'code' => $code,
            'document' => $document,
        ]);
    }
}
