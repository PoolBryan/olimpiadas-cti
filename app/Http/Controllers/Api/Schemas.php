<?php

namespace App\Http\Controllers\Api;

/**
 * @OA\Schema(
 *     schema="ResultItem",
 *     type="object",
 *     @OA\Property(property="position",         type="integer", example=1),
 *     @OA\Property(property="score",             type="number",  example=98.5),
 *     @OA\Property(
 *         property="type_scholarship",
 *         type="string",
 *         enum={"SB", "BC", "BM"},
 *         example="BC",
 *         description="SB=Semi Beca, BC=Beca Completa, BM=Beca Media"
 *     ),
 *     @OA\Property(
 *         property="student",
 *         type="object",
 *         @OA\Property(property="dni",      type="string", example="7283****"),
 *         @OA\Property(property="fullname", type="string", example="Alvarez Rojas, Mariana")
 *     ),
 *     @OA\Property(property="olympic",  type="string", example="Olimpiada Matemática 2026"),
 *     @OA\Property(property="period",   type="string", example="2026-1"),
 *     @OA\Property(property="school",   type="string", example="I.E. Los Próceres"),
 *     @OA\Property(property="grade",    type="string", example="5to Grado"),
 *     @OA\Property(property="section",  type="string", example="A")
 * )
 */
class Schemas {}