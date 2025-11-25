<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UpcomingMaintenance;
use App\Models\MaintenanceRecord;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class UpcomingMaintenanceController extends Controller
{
    /**
     * GET /api/upcoming-maintenance
     * List with optional filters: status, priority, car_id, type_id, due_before, due_after
     */
    public function index(Request $request)
    {
        $query = UpcomingMaintenance::query();

        if ($request->has('car_id')) {
            $query->where('car_id', $request->car_id);
        }

        if ($request->has('type_id')) {
            $query->where('type_id', $request->type_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->has('due_before')) {
            $query->where('due_date', '<=', Carbon::parse($request->due_before));
        }

        if ($request->has('due_after')) {
            $query->where('due_date', '>=', Carbon::parse($request->due_after));
        }

        // order: overdue first, then due soon, then by due_date asc
        $items = $query->orderByRaw("FIELD(status, 'overdue', 'pending', 'done', 'canceled') ASC")
            ->orderBy('due_date', 'asc')
            ->with(['car', 'maintenanceType', 'lastMaintenance'])
            ->paginate(20);

        return response()->json($items);
    }

    public function count()
    {
        $count = \App\Models\MaintenanceRecord::where('next_maintenance_date', '>', now())->count();

        return response()->json([
            'upcoming_count' => $count
        ]);
    }

    public function getUpcoming()
{
    return MaintenanceRecord::whereDate('maintenance_date', '>', now())->get();

}



    /**
     * GET /api/upcoming-maintenance/{id}
     */
    public function show($id)
    {
        $item = UpcomingMaintenance::with(['car', 'maintenanceType', 'lastMaintenance'])->findOrFail($id);
        return response()->json($item);
    }

    /**
     * POST /api/upcoming-maintenance
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'car_id' => 'required|integer|exists:cars,id',
            'type_id' => 'required|integer|exists:maintenance_types,id',
            'due_date' => 'nullable|date',
            'due_mileage' => 'nullable|integer',
            'notes' => 'nullable|string',
            'last_maintenance_id' => 'nullable|integer|exists:maintenance_records,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        // ensure status default
        $data['status'] = $data['status'] ?? 'pending';

        $upcoming = UpcomingMaintenance::create($data);

        // priority will be automatically computed by model boot() if due_date present
        $upcoming->refresh();

        return response()->json($upcoming, 201);
    }

    /**
     * PUT /api/upcoming-maintenance/{id}
     */
    public function update(Request $request, $id)
    {
        $upcoming = UpcomingMaintenance::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'due_date' => 'nullable|date',
            'due_mileage' => 'nullable|integer',
            'notes' => 'nullable|string',
            'status' => 'nullable|in:pending,done,canceled,overdue',
            'priority' => 'nullable|in:low,medium,high'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $upcoming->update($validator->validated());
        $upcoming->refresh();

        return response()->json($upcoming);
    }

    /**
     * DELETE /api/upcoming-maintenance/{id}
     */
    public function destroy($id)
    {
        $upcoming = UpcomingMaintenance::findOrFail($id);
        $upcoming->delete();

        return response()->json(['success' => true]);
    }

    /**
     * POST /api/upcoming-maintenance/suggest
     * Body: { car_id, type_id }
     * Returns suggested due_date and due_mileage based on last history for same car & type.
     */
    public function suggestNext(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'car_id' => 'required|integer|exists:cars,id',
            'type_id' => 'required|integer|exists:maintenance_types,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $carId = $request->car_id;
        $typeId = $request->type_id;

        // fetch last 2 records for same car & type ordered desc by date/mileage
        $lastRecords = MaintenanceRecord::where('car_id', $carId)
            ->where('type_id', $typeId)
            ->orderBy('maintenance_date', 'desc')
            ->orderBy('id', 'desc')
            ->take(2)
            ->get();

        // default suggestion if no history
        $defaultDaysAhead = 180; // 6 months
        $defaultMileageAhead = 5000;

        if ($lastRecords->count() == 0) {
            $suggestedDate = Carbon::now()->addDays($defaultDaysAhead)->toDateString();
            $suggestedMileage = null;
            return response()->json([
                'suggested_date' => $suggestedDate,
                'suggested_mileage' => $suggestedMileage,
                'note' => 'No previous records found. Using default interval.'
            ]);
        }

        if ($lastRecords->count() == 1) {
            $last = $lastRecords->first();
            $suggestedDate = Carbon::parse($last->maintenance_date)->addDays($defaultDaysAhead)->toDateString();
            $suggestedMileage = $last->mileage ? ($last->mileage + $defaultMileageAhead) : null;

            return response()->json([
                'suggested_date' => $suggestedDate,
                'suggested_mileage' => $suggestedMileage,
                'note' => 'Only one previous record found. Using default interval added to last record.'
            ]);
        }

        // have 2 records -> compute average delta (days and mileage)
        $r1 = $lastRecords[0];
        $r2 = $lastRecords[1];

        // compute days delta using dates (r1 is most recent)
        try {
            $date1 = Carbon::parse($r1->maintenance_date);
            $date2 = Carbon::parse($r2->maintenance_date);
            $daysDiff = max(1, $date2->diffInDays($date1)); // avoid 0
            $avgDays = intval($daysDiff); // since we have only two, use that diff
            $suggestedDate = $date1->addDays($avgDays)->toDateString();
        } catch (\Exception $e) {
            $suggestedDate = Carbon::now()->addDays($defaultDaysAhead)->toDateString();
        }

        // compute mileage diff if both have mileage
        if ($r1->mileage && $r2->mileage) {
            $mileageDiff = abs($r1->mileage - $r2->mileage);
            $avgMileage = intval($mileageDiff); // for two records it's the diff
            $suggestedMileage = $r1->mileage + $avgMileage;
        } else {
            $suggestedMileage = $r1->mileage ? $r1->mileage + $defaultMileageAhead : null;
        }

        return response()->json([
            'suggested_date' => $suggestedDate,
            'suggested_mileage' => $suggestedMileage,
            'based_on' => [
                'last_record' => $r1,
                'previous_record' => $r2
            ]
        ]);
    }

    /**
     * POST /api/upcoming-maintenance/from-record
     * Create upcoming maintenance directly from a maintenance_record id (after user chooses "Schedule Next?")
     * Body: { maintenance_id, due_date (optional), due_mileage (optional), notes (optional) }
     */
    public function createFromMaintenanceRecord(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'maintenance_id' => 'required|integer|exists:maintenance_records,id',
            'due_date' => 'nullable|date',
            'due_mileage' => 'nullable|integer',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $record = MaintenanceRecord::findOrFail($request->maintenance_id);

        // If user provided due_date/due_mileage use them, otherwise we can call suggestNext logic
        $dueDate = $request->due_date;
        $dueMileage = $request->due_mileage;

        if (!$dueDate || !$dueMileage) {
            // reuse suggest logic: call suggestNext behavior
            $suggestResp = $this->suggestNext(new Request([
                'car_id' => $record->car_id,
                'type_id' => $record->type_id
            ]));

            $payload = json_decode($suggestResp->getContent(), true);
            if (!$dueDate && isset($payload['suggested_date'])) {
                $dueDate = $payload['suggested_date'];
            }
            if (!$dueMileage && isset($payload['suggested_mileage'])) {
                $dueMileage = $payload['suggested_mileage'];
            }
        }

        $upcoming = UpcomingMaintenance::create([
            'car_id' => $record->car_id,
            'type_id' => $record->type_id,
            'due_date' => $dueDate,
            'due_mileage' => $dueMileage,
            'notes' => $request->notes ?? null,
            'last_maintenance_id' => $record->id,
            'status' => 'pending'
        ]);

        return response()->json($upcoming, 201);
    }
}
