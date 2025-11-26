import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import { formatManilaDate, getTimezoneInfo } from '../utils/timezone';

const App: React.FC = () => {
    const [isHovered, setIsHovered] = useState(false);
    const [currentTime, setCurrentTime] = useState(formatManilaDate());
    const [timezoneInfo, setTimezoneInfo] = useState(getTimezoneInfo());

    // Update time every second
    useEffect(() => {
        const timer = setInterval(() => {
            setCurrentTime(formatManilaDate());
            setTimezoneInfo(getTimezoneInfo());
        }, 1000);

        return () => clearInterval(timer);
    }, []);

    return (
        <div className="d-flex flex-column justify-content-center align-items-center min-vh-100">
            <motion.div
                initial={{ opacity: 0, y: -50 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.6 }}
                className="container"
            >
                <div className="row justify-content-center">
                    <div className="col-md-8 col-lg-6">
                        <motion.div
                            className="card shadow-lg border-0"
                            whileHover={{ scale: 1.02 }}
                            transition={{ type: 'spring', stiffness: 400, damping: 10 }}
                        >
                            <div className="card-body p-5">
                                <motion.h1
                                    className="card-title text-center mb-4 text-primary"
                                    initial={{ opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    transition={{ delay: 0.2, duration: 0.5 }}
                                >
                                    Welcome to React!
                                </motion.h1>

                                <motion.p
                                    className="card-text text-center text-muted mb-4"
                                    initial={{ opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    transition={{ delay: 0.3, duration: 0.5 }}
                                >
                                    Your Laravel + React + TypeScript + Bootstrap + Framer Motion setup is ready
                                    to go.
                                </motion.p>

                                {/* Timezone Information */}
                                <motion.div
                                    className="alert alert-info mb-4"
                                    initial={{ opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    transition={{ delay: 0.35, duration: 0.5 }}
                                >
                                    <div className="text-center">
                                        <h6 className="mb-2">🌏 Current Time (Asia/Manila)</h6>
                                        <p className="mb-1 fw-bold" style={{ fontSize: '1.1rem' }}>
                                            {currentTime}
                                        </p>
                                        <small className="text-muted">
                                            Timezone: {timezoneInfo.timezone} (UTC {timezoneInfo.utcOffset})
                                        </small>
                                    </div>
                                </motion.div>

                                <div className="d-grid gap-3">
                                    <motion.button
                                        className="btn btn-primary btn-lg"
                                        onMouseEnter={() => setIsHovered(true)}
                                        onMouseLeave={() => setIsHovered(false)}
                                        whileHover={{ scale: 1.05 }}
                                        whileTap={{ scale: 0.95 }}
                                        onClick={() => alert('🚀 Let\'s build something amazing!')}
                                    >
                                        {isHovered ? '🚀 Get Started' : 'Get Started'}
                                    </motion.button>

                                    <motion.button
                                        className="btn btn-outline-secondary btn-lg"
                                        whileHover={{ scale: 1.05 }}
                                        whileTap={{ scale: 0.95 }}
                                        onClick={() => alert('Learn more about Laravel & React')}
                                    >
                                        Learn More
                                    </motion.button>
                                </div>

                                <motion.div
                                    className="mt-4 p-3 bg-light rounded"
                                    initial={{ opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    transition={{ delay: 0.4, duration: 0.5 }}
                                >
                                    <p className="text-center text-secondary small mb-0">
                                        Built with ❤️ using Laravel, React, TypeScript, Bootstrap & Framer Motion
                                    </p>
                                    <p className="text-center text-secondary small mb-0 mt-2">
                                        ⏰ All times displayed in Asia/Manila timezone
                                    </p>
                                </motion.div>
                            </div>
                        </motion.div>
                    </div>
                </div>
            </motion.div>
        </div>
    );
};

export default App;