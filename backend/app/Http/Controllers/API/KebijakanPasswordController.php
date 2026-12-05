<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KebijakanPasswordService;
use Illuminate\Http\Request;

class KebijakanPasswordController extends Controller
{
    use RespondsWithService;

    public function __construct(private KebijakanPasswordService $service) {}

    public function getKebijakanPassword(Request $request)
    {
        $response = $this->execute(
            $request,
            'KEBIJAKAN-PASSWORD',
            [],
            [],
            fn($validated, $actor) => $this->service->getDataKebijakanPassword(),
        );

        return $response;
    }
}
