<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract\Enum;

enum EtlErrorCode: string
{
    case MissingRequiredField = 'missing_required_field';
    case InvalidFieldValue = 'invalid_field_value';
    case UnsupportedFieldValue = 'unsupported_field_value';
    case AmbiguousColumn = 'ambiguous_column';
    case StructureViolation = 'structure_violation';
    case InvalidNumber = 'invalid_number';
    case InvalidDate = 'invalid_date';
    case InvalidBoolean = 'invalid_boolean';
    case InvalidEmail = 'invalid_email';
    case InvalidIban = 'invalid_iban';
    case InvalidBic = 'invalid_bic';
    case InvalidUrl = 'invalid_url';
    case InvalidUuid = 'invalid_uuid';
    case InvalidJson = 'invalid_json';
    case InvalidCountry = 'invalid_country';
    case InvalidCurrency = 'invalid_currency';
    case UnmappedValue = 'unmapped_value';
    case PatternMismatch = 'pattern_mismatch';
    case MissingTemplateValue = 'missing_template_value';
    case RowValidationFailed = 'row_validation_failed';

    case InvalidConfiguration = 'invalid_configuration';
    case UnknownComponent = 'unknown_component';
    case FieldProcessingFailed = 'field_processing_failed';
    case WriterFailed = 'writer_failed';
    case ObserverFailed = 'observer_failed';
    case MissingContextValue = 'missing_context_value';
    case UnexpectedError = 'unexpected_error';
}
