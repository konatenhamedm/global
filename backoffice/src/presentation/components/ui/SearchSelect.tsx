import { CustomSelect } from '@/components/ui/CustomSelect'
import { Field } from './Field'

export interface Option { value: string | number; label: string; hint?: string; image?: string | null }

/** Liste avec recherche : CustomSelect (react-select) du front-web, avec sous-titre par option. */
export function SearchSelect({ label, value, onChange, options, placeholder = 'Sélectionner…', error, loading, disabled }: {
  label?: string; value: string | number | null | undefined; onChange: (v: string | number) => void; options: Option[]
  placeholder?: string; error?: string; loading?: boolean; disabled?: boolean
}) {
  const current = options.find(o => String(o.value) === String(value ?? '')) ?? null
  return (
    <Field label={label} error={error}>
      <CustomSelect options={options} value={current} placeholder={placeholder} isLoading={loading} isDisabled={disabled} isClearable={false} error={error}
        containerClassName="mb-0" getOptionValue={(o: Option) => String(o.value)}
        filterOption={(o: { data: Option }, q: string) => `${o.data.label} ${o.data.hint ?? ''}`.toLowerCase().includes(q.toLowerCase())}
        noOptionsMessage={() => 'Aucun résultat'}
        formatOptionLabel={(o: Option, meta: { context: string }) => meta.context === 'menu' && (o.hint || o.image)
          ? <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
              {o.image && <img src={o.image} alt="" loading="lazy" style={{ width: 52, height: 36, objectFit: 'cover', borderRadius: 6, flexShrink: 0 }} />}
              <div><div>{o.label}</div>{o.hint && <div style={{ fontSize: 11, opacity: .65, fontWeight: 500 }}>{o.hint}</div>}</div></div> : o.label}
        onChange={(o: Option | null) => o && onChange(o.value)} />
    </Field>
  )
}
