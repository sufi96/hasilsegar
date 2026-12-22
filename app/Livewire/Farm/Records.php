<?php

namespace App\Livewire\Farm;

use App\Livewire\Concerns\RolePage;
use App\Models\Crop;
use App\Services\FarmDiary;
use App\Services\FarmStats;
use App\Support\BusinessClock;
use Livewire\Component;

class Records extends Component
{
    use RolePage;

    public string $type = '';

    public $cropId = '';

    public string $note = '';

    public $safetyDays = 7;

    public function choose(string $type): void
    {
        $this->resetValidation();
        $this->message = null;
        $this->type = $this->type === $type ? '' : $type;
        $this->cropId = auth()->user()->farm->listings()->value('crop_id') ?? '';
    }

    public function save(FarmDiary $diary): void
    {
        $this->validate(['type' => 'required|in:tanam,baja,racun,lain', 'cropId' => 'required|exists:crops,id', 'note' => 'required|string|max:200',
            'safetyDays' => 'exclude_unless:type,racun|required|integer|min:1|max:90'], [],
            ['cropId' => 'crop', 'safetyDays' => 'safety period', 'note' => $this->type === 'racun' ? 'product name' : 'note']);
        $this->attempt(function () use ($diary) {
            $removed = $diary->add(auth()->user()->farm, $this->type, (int) $this->cropId, $this->note, (int) $this->safetyDays);
            $crop = Crop::find($this->cropId)->name;

            return match (true) {
                $this->type !== 'racun' => 'Record saved.',
                $removed > 0 => "Saved. {$crop} is paused for {$this->safetyDays} days, and {$removed} paid crates were removed and refunded because they are not safe to harvest.",
                default => "Saved. {$crop} cannot be harvested for {$this->safetyDays} days, so sales are paused.",
            };
        });
        $this->reset('type', 'note', 'safetyDays');
    }

    public function render(FarmStats $stats, BusinessClock $clock)
    {
        $farm = auth()->user()->farm;

        return view('livewire.farm.records', ['crops' => Crop::orderBy('name')->get(), 'complete' => $stats->records($farm), 'today' => $clock->now(),
            'records' => $farm->records()->with('crop')->orderByDesc('date')->orderByDesc('id')->limit(30)->get()]);
    }
}
