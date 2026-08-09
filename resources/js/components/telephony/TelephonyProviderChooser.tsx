import React from 'react';
import { useTranslation } from 'react-i18next';
import { useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { AlertCircle, Phone } from 'lucide-react';

interface ProviderOption {
  value: string;
  label: string;
}

export interface TelephonyProviderChooserProps {
  /** The pre-selected provider. */
  provider: string;
  providers: ProviderOption[];
  /** Where the choice is submitted. */
  submitUrl: string;
  /** Submit button label once a choice is ready to send. */
  submitLabel: string;
  heading: string;
  /** One line under the heading. */
  description: string;
  /** The permanence warning. */
  warning: string;
}

/**
 * The Twilio/Plivo chooser itself — no layout or page title of its own.
 * See `pages/Admin/Telephony/Choose.tsx` for the page around it.
 */
export default function TelephonyProviderChooser({
  provider,
  providers,
  submitUrl,
  submitLabel,
  heading,
  description,
  warning,
}: TelephonyProviderChooserProps) {
  const { t } = useTranslation();
  const { data, setData, post, processing, errors } = useForm({ provider });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post(submitUrl);
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center space-x-3">
        <Phone className="w-8 h-8 text-blue-600" />
        <div>
          <h2 className="text-2xl font-bold text-gray-900 dark:text-white">
            {heading}
          </h2>
          <p className="text-gray-600 dark:text-gray-400">
            {description}
          </p>
        </div>
      </div>

      <Alert variant="destructive">
        <AlertCircle className="h-4 w-4" />
        <AlertDescription>
          {warning}
        </AlertDescription>
      </Alert>

      <form onSubmit={handleSubmit} className="space-y-4">
        <RadioGroup
          value={data.provider}
          onValueChange={(value) => setData('provider', value)}
          className="space-y-3"
        >
          {providers.map((option) => (
            <label
              key={option.value}
              htmlFor={`provider-${option.value}`}
              className={`flex items-center justify-between rounded-lg border p-4 cursor-pointer transition-colors ${
                data.provider === option.value
                  ? 'border-blue-600 bg-blue-50 dark:border-blue-500 dark:bg-blue-950/30'
                  : 'border-gray-200 dark:border-gray-700'
              }`}
            >
              <span className="font-medium text-gray-900 dark:text-white">{option.label}</span>
              <RadioGroupItem value={option.value} id={`provider-${option.value}`} />
            </label>
          ))}
        </RadioGroup>
        {errors.provider && (
          <p className="text-sm text-red-600 mt-1">{errors.provider}</p>
        )}

        <div className="flex justify-end pt-4 border-t dark:border-gray-700">
          <Button type="submit" disabled={processing} size="lg">
            {processing ? t('common.saving') : submitLabel}
          </Button>
        </div>
      </form>
    </div>
  );
}
