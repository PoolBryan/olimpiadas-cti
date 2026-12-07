<?php

namespace App\Http\Controllers;

use App\Models\Audit\AuditLog;
use Illuminate\Http\Request;

class AuditLogsController extends Controller
{
    public ?array $extend = null;
    protected int $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');

        $this->extend = [
            'title'       => 'Auditoría',
            'title_form'  => 'auditoria',
            'view'        => 'list',
            'controller'  => 'audit_log',
            'totalRecord' => AuditLog::count(),
        ];
    }

    public function index()
    {
        $data = AuditLog::with('user')
            ->orderBy('codaudit_log', 'DESC')
            ->limit($this->perPage)
            ->get();

        return view('audit_log.list', [
            'extend' => $this->extend,
            'data'   => $data,
        ]);
    }

    public function records(int $from, int $to, string $keyword = 'null')
    {
        $query = AuditLog::with('user.person')->orderBy('codaudit_log', 'DESC');

        if ($keyword && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->where('action',      'ILIKE', "%{$keyword}%")
                  ->orWhere('entity_type', 'ILIKE', "%{$keyword}%")
                  ->orWhere('description', 'ILIKE', "%{$keyword}%")
                  ->orWhere('ip_address',  'ILIKE', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $data  = $query->skip($from)->take($to - $from)->get();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $total,
            'from'    => $from,
            'to'      => $to,
        ]);
    }

}