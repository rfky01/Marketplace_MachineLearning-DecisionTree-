import React, { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';

const Icons = {
    Back: () => (
        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
    ),
    Calendar: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
    ),
    Location: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
    ),
    Phone: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.95.68l1.5 4.49a1 1 0 01-.5 1.21l-2.26 1.13a11.04 11.04 0 005.52 5.52l1.13-2.26a1 1 0 011.21-.5l4.49 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.72 21 3 14.28 3 6V5z" />
        </svg>
    ),
};

export default function PublicProfile() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [profile, setProfile] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const fetchPublicProfile = async () => {
            const token = localStorage.getItem('token');

            try {
                const response = await fetch(`/api/user/${id}/public-profile`, {
                    headers: {
                        Authorization: `Bearer ${token}`,
                        Accept: 'application/json',
                    },
                });
                const data = await response.json();

                if (data.success) {
                    setProfile(data.data);
                }
            } catch (error) {
                console.error('Error fetching profile:', error);
            } finally {
                setLoading(false);
            }
        };

        fetchPublicProfile();
    }, [id]);

    const getPhotoUrl = (photo) => {
        if (!photo) return null;
        return photo.startsWith('http') ? photo : `/storage/${photo}`;
    };

    const formatJoinDate = (date) => {
        if (!date) return '-';
        return new Date(date).toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
    };

    const formatFullAddress = (profileData) => {
        const parts = [
            profileData?.address,
            profileData?.dusun_rt_rw,
        ].map((part) => (part || '').trim()).filter(Boolean);

        return parts.join('\n');
    };

    const roleLabel = profile?.role === 'penjual' ? 'Penjual' : 'Pembeli';

    if (loading) {
        return (
            <div className="min-h-screen flex items-center justify-center bg-gray-50">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
            </div>
        );
    }

    if (!profile) {
        return (
            <div className="flex flex-col items-center justify-center h-screen bg-gray-50 text-gray-500">
                <p className="text-xl font-bold">Pengguna tidak ditemukan</p>
                <button onClick={() => navigate(-1)} className="mt-4 text-blue-600 hover:text-blue-800 font-medium flex items-center gap-2">
                    <Icons.Back /> Kembali
                </button>
            </div>
        );
    }

    const fullAddress = formatFullAddress(profile);

    return (
        <div className="min-h-screen bg-gray-50 pb-20">
            <div className="h-48 bg-gradient-to-r from-blue-600 to-indigo-700 relative">
                <div className="max-w-6xl mx-auto px-4 h-full relative">
                    <button
                        onClick={() => navigate(-1)}
                        className="absolute top-6 left-4 bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm font-bold backdrop-blur-sm transition flex items-center gap-2"
                    >
                        <Icons.Back /> Kembali
                    </button>
                </div>
            </div>

            <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-20 relative z-10">
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div className="lg:col-span-1">
                        <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col items-center text-center sticky top-24">
                            <div className="w-32 h-32 rounded-full border-4 border-white bg-white shadow-md overflow-hidden mb-4">
                                {getPhotoUrl(profile.profile_photo) ? (
                                    <img src={getPhotoUrl(profile.profile_photo)} alt={profile.name} className="w-full h-full object-cover" />
                                ) : (
                                    <div className="w-full h-full bg-gray-200 flex items-center justify-center text-4xl font-bold text-gray-400">
                                        {profile.name?.charAt(0).toUpperCase()}
                                    </div>
                                )}
                            </div>

                            <h1 className="text-xl font-bold text-gray-800 mb-1">{profile.name}</h1>
                            <p className="text-sm text-gray-500 mb-4">{roleLabel}</p>

                            <div className="w-full border-t border-gray-100 my-4"></div>

                            <div className="w-full space-y-3 text-left">
                                <div className="flex items-center gap-3 text-sm text-gray-600">
                                    <div className="w-8 h-8 rounded-full bg-green-50 flex items-center justify-center text-green-500 flex-shrink-0">
                                        <Icons.Calendar />
                                    </div>
                                    <span>Bergabung {formatJoinDate(profile.created_at)}</span>
                                </div>

                                {fullAddress && (
                                    <div className="flex items-start gap-3 text-sm text-gray-600">
                                        <div className="w-8 h-8 rounded-full bg-orange-50 flex items-center justify-center text-orange-500 flex-shrink-0">
                                            <Icons.Location />
                                        </div>
                                        <span className="leading-snug whitespace-pre-line">{fullAddress}</span>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="lg:col-span-2 space-y-6">
                        <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                            <h3 className="text-sm font-bold text-gray-800 uppercase tracking-wide border-b border-gray-100 pb-3 mb-4">
                                Tentang Saya
                            </h3>
                            <p className="text-gray-600 leading-relaxed text-sm">
                                {profile.bio || 'Pengguna ini belum menambahkan bio.'}
                            </p>
                        </div>

                        <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                            <h3 className="text-sm font-bold text-gray-800 uppercase tracking-wide border-b border-gray-100 pb-3 mb-4">
                                Informasi Penjual
                            </h3>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <p className="text-xs text-gray-400 font-bold uppercase mb-1">Nomor Telepon / WA</p>
                                    <p className="text-gray-800 font-medium flex items-center gap-2">
                                        <span className="text-blue-500"><Icons.Phone /></span>
                                        {profile.phone || '-'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-gray-400 font-bold uppercase mb-1">Jenis Kelamin</p>
                                    <p className="text-gray-800 font-medium">{profile.jenis_kelamin || '-'}</p>
                                </div>
                            </div>
                        </div>

                        <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                            <h3 className="text-sm font-bold text-gray-800 uppercase tracking-wide border-b border-gray-100 pb-3 mb-4 flex items-center gap-2">
                                <Icons.Location /> Alamat Lengkap
                            </h3>
                            <div className="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <p className="text-gray-700 text-sm leading-relaxed whitespace-pre-line">
                                    {fullAddress || 'Pengguna belum mengisi alamat lengkap.'}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
