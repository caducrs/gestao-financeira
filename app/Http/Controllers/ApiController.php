<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\User;
use App\Services\Reports;
use App\Services\TransactionService;
use App\Support\Month;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ApiController extends Controller
{
    public function token(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'device' => ['required', 'string', 'max:60']]);
        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        return response()->json(['token' => $user->createToken($data['device'], ['*'], now()->addDays(30))->plainTextToken], 201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $month = Month::from($request->query('month'));

        return TransactionResource::collection(
            $request->user()->transactions()
                ->whereBetween('due_date', [$month->startOfDay(), $month->endOfMonth()])
                ->orderBy('due_date')->orderBy('id')->paginate(50)->withQueryString()
        );
    }

    public function store(TransactionRequest $request, TransactionService $service): JsonResponse
    {
        $created = $service->create($request->user(), $request->payload());

        return TransactionResource::collection($created->map->refresh())->response()->setStatusCode(201);
    }

    public function summary(Request $request, Reports $reports): JsonResponse
    {
        $month = Month::from($request->query('month'));

        return response()->json(['month' => $month->format('Y-m'), ...$reports->summary($request->user(), $month)]);
    }
}
