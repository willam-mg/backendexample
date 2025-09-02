<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Http\Resources\CashMovementResource;
use App\Http\Resources\SeizureActResource;
use App\Models\CashMovement;
use App\Models\SeizureAct;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Calculation\Logical\Boolean;

class SeizureActService
{
    public function __construct() {}

    public function list(): AnonymousResourceCollection | array
    {
        $dataResult = SeizureAct::get();

        return SeizureActResource::collection($dataResult);
    }

    public function create(Array $data, $items): SeizureActResource
    {
        try {
            DB::beginTransaction();

            $data['performed_by'] = auth()->guard()->user()->id;
            $seizureAct = SeizureAct::create($data);

            foreach ($items as $item) {
                $seizureAct->items()->create([
                    'currency' => $item['currency'],
                    'denomination' => $item['denomination'],
                    'number' => $item['number'],
                    'series' => $item['series'],
                    'seizure_reason' => $item['seizure_reason'],
                    'falsification_type' => $item['falsification_type'],
                    'quantity' => $item['quantity'],
                ]);
            }

            DB::commit();
            return new SeizureActResource($seizureAct);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
