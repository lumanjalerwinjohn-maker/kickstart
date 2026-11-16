/**
 * Kickstart Football Academy - Frontend Firebase Client
 * Connects the web frontend directly to Cloud Firestore in real-time.
 */
(function(window) {
    'use strict';

    const firebaseConfig = {
        apiKey: "AIzaSyDhX4GHkuch6oc9CLEZccLshelKyshAUM8",
        authDomain: "kickstart-9a0c5.firebaseapp.com",
        projectId: "kickstart-9a0c5",
        appId: "1:839653280570:web:98a9c8fa71309767ea1e03"
    };

    let app = null;
    let db = null;
    let activeDirectUnsub = null;
    let activeGroupUnsub = null;
    let activeUserUnsub = null;

    const KickstartFirebase = {
        config: firebaseConfig,
        isInitialized: false,

        /**
         * Initialize Firebase on the client-side
         */
        init: function() {
            if (this.isInitialized) return true;
            try {
                if (typeof firebase === 'undefined') {
                    console.info('[Firebase] Firebase SDK not loaded on this page.');
                    return false;
                }
                if (!firebase.apps || firebase.apps.length === 0) {
                    app = firebase.initializeApp(firebaseConfig);
                } else {
                    app = firebase.app();
                }
                db = firebase.firestore();
                this.isInitialized = true;
                console.info('[Firebase] Connected to project kickstart-9a0c5 successfully.');
                return true;
            } catch (err) {
                console.warn('[Firebase] Client initialization warning:', err.message);
                return false;
            }
        },

        getDb: function() {
            if (!this.isInitialized) this.init();
            return db;
        },

        /**
         * Real-time listener for direct 1-on-1 messages
         */
        listenDirectMessages: function(userId1, userId2, onMessageCallback) {
            if (!this.init() || !db) return null;
            if (activeDirectUnsub) {
                activeDirectUnsub();
                activeDirectUnsub = null;
            }

            const u1 = parseInt(userId1, 10);
            const u2 = parseInt(userId2, 10);
            if (!u1 || !u2) return null;

            try {
                // Listen to messages collection
                activeDirectUnsub = db.collection('messages')
                    .onSnapshot((snapshot) => {
                        snapshot.docChanges().forEach((change) => {
                            if (change.type === 'added') {
                                const data = change.doc.data();
                                const sId = parseInt(data.sender_id, 10);
                                const rId = parseInt(data.receiver_id, 10);
                                if ((sId === u1 && rId === u2) || (sId === u2 && rId === u1)) {
                                    if (typeof onMessageCallback === 'function') {
                                        onMessageCallback({
                                            id: parseInt(change.doc.id, 10) || data.id,
                                            sender_id: sId,
                                            receiver_id: rId,
                                            message: data.message,
                                            created_at: data.created_at,
                                            is_read: data.is_read || 0
                                        });
                                    }
                                }
                            }
                        });
                    }, (err) => {
                        console.warn('[Firebase] Direct messages listener notice:', err.message);
                    });

                return activeDirectUnsub;
            } catch (e) {
                console.warn('[Firebase] Direct listener error:', e);
                return null;
            }
        },

        /**
         * Real-time listener for group messages
         */
        listenGroupMessages: function(groupId, onMessageCallback) {
            if (!this.init() || !db) return null;
            if (activeGroupUnsub) {
                activeGroupUnsub();
                activeGroupUnsub = null;
            }

            const gId = parseInt(groupId, 10);
            if (!gId) return null;

            try {
                activeGroupUnsub = db.collection('chat_group_messages')
                    .onSnapshot((snapshot) => {
                        snapshot.docChanges().forEach((change) => {
                            if (change.type === 'added') {
                                const data = change.doc.data();
                                if (parseInt(data.group_id, 10) === gId) {
                                    if (typeof onMessageCallback === 'function') {
                                        onMessageCallback({
                                            id: parseInt(change.doc.id, 10) || data.id,
                                            group_id: gId,
                                            sender_id: parseInt(data.sender_id, 10),
                                            message: data.message,
                                            created_at: data.created_at
                                        });
                                    }
                                }
                            }
                        });
                    }, (err) => {
                        console.warn('[Firebase] Group messages listener notice:', err.message);
                    });

                return activeGroupUnsub;
            } catch (e) {
                console.warn('[Firebase] Group listener error:', e);
                return null;
            }
        },

        /**
         * Real-time listener for user profile/XP updates
         */
        listenUser: function(userId, onUpdateCallback) {
            if (!this.init() || !db) return null;
            const uId = String(userId);

            try {
                return db.collection('users').doc(uId)
                    .onSnapshot((doc) => {
                        if (doc.exists && typeof onUpdateCallback === 'function') {
                            onUpdateCallback(doc.data());
                        }
                    }, (err) => {
                        console.warn('[Firebase] User listener notice:', err.message);
                    });
            } catch (e) {
                console.warn('[Firebase] User listener error:', e);
                return null;
            }
        },

        /**
         * Real-time listener for leaderboard updates
         */
        listenLeaderboard: function(onUpdateCallback) {
            if (!this.init() || !db) return null;
            try {
                return db.collection('users')
                    .orderBy('xp', 'desc')
                    .limit(50)
                    .onSnapshot((snapshot) => {
                        const users = [];
                        snapshot.forEach((doc) => {
                            users.push({ id: doc.id, ...doc.data() });
                        });
                        if (typeof onUpdateCallback === 'function') {
                            onUpdateCallback(users);
                        }
                    }, (err) => {
                        console.warn('[Firebase] Leaderboard listener notice:', err.message);
                    });
            } catch (e) {
                console.warn('[Firebase] Leaderboard listener error:', e);
                return null;
            }
        },

        /**
         * Stop all active listeners
         */
        stopAllListeners: function() {
            if (activeDirectUnsub) { activeDirectUnsub(); activeDirectUnsub = null; }
            if (activeGroupUnsub) { activeGroupUnsub(); activeGroupUnsub = null; }
            if (activeUserUnsub) { activeUserUnsub(); activeUserUnsub = null; }
        }
    };

    // Auto-init when Firebase SDK is present
    if (typeof firebase !== 'undefined') {
        KickstartFirebase.init();
    }

    window.KickstartFirebase = KickstartFirebase;

})(window);

