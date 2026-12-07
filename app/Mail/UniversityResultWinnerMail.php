<?php

namespace App\Mail;

use App\Models\System\UniversityResult;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UniversityResultWinnerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public UniversityResult $result)
    {
    }

    public function build()
    {
        $person = $this->result->person;
        $scholarshipLabel = $this->result->type_scholarship === 'BC'
            ? 'Beca Completa'
            : 'Media Beca';

        return $this->subject('¡Felicidades! Resultado de la Olimpiada Universitaria')
            ->view('emails.university_result_winner')
            ->with([
                'fullname'         => trim(($person->firstname ?? '') . ' ' . ($person->lastname_father ?? '') . ' ' . ($person->lastname_mom ?? '')),
                'careerName'       => $this->result->career?->name_large,
                'cycleName'        => $this->result->cycle?->name_large,
                'olympicName'      => $this->result->olympic?->name,
                'score'            => $this->result->score,
                'scholarshipLabel' => $scholarshipLabel,
                'programWebUrl'    => env('PROGRAM_WEB_URL', 'https://ouitd.ctiunsm.com/'),
            ]);
    }
}
