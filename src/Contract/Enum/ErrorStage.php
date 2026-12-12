<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract\Enum;

enum ErrorStage: string
{
    case Configuration = 'configuration';
    case Structure = 'structure';
    case FieldResolution = 'field_resolution';
    case FieldTransformation = 'field_transformation';
    case FieldProcessing = 'field_processing';
    case RowFiltering = 'row_filtering';
    case RowValidation = 'row_validation';
    case Writing = 'writing';
    case Pipeline = 'pipeline';
    case Observer = 'observer';
}
