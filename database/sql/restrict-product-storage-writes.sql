-- Enter the same Supabase Authentication user IDs in this array and in
-- the backend's SUPABASE_ADMIN_USER_IDS setting before applying the policy.
DO $$
DECLARE
    admin_ids uuid[] := ARRAY[]::uuid[];
    admin_check text;
BEGIN
    IF cardinality(admin_ids) = 0 OR EXISTS (
        SELECT 1
        FROM unnest(admin_ids) AS admin(id)
        WHERE NOT EXISTS (SELECT 1 FROM auth.users WHERE users.id = admin.id)
    ) THEN
        RAISE EXCEPTION 'Provide existing Supabase admin user IDs before applying this policy';
    END IF;

    admin_check := format(
        'bucket_id = %L AND (SELECT auth.uid()) = ANY (%L::uuid[])',
        'products',
        admin_ids
    );

    EXECUTE format(
        'ALTER POLICY "Allow auth insert access to products" ON storage.objects TO authenticated WITH CHECK (%s)',
        admin_check
    );
    EXECUTE format(
        'ALTER POLICY "Allow auth update access to products" ON storage.objects TO authenticated USING (%s) WITH CHECK (%s)',
        admin_check,
        admin_check
    );
    EXECUTE format(
        'ALTER POLICY "Allow auth delete access to products" ON storage.objects TO authenticated USING (%s)',
        admin_check
    );
END
$$;
